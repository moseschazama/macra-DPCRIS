<?php

namespace App\Services;

use App\Models\District;
use App\Models\ImportRun;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Throwable;

class CsvImporter
{
    public function __construct(
        private readonly ParcelRegistrationService $registration,
        private readonly AuditLogger $audit,
        private readonly PiiHasher $pii,
    ) {}

    public function import(Operator $operator, string $csvContent, string $filename, ?User $actor = null, ?int $apiClientId = null, string $profile = 'default'): ImportRun
    {
        $maxBytes = (int) config('dpcris.import.max_bytes', 2_097_152);
        if (strlen($csvContent) > $maxBytes) {
            throw new InvalidArgumentException('CSV file exceeds the 2 MB limit.');
        }

        $fileHash = hash('sha256', $csvContent);

        $existing = ImportRun::query()
            ->where('operator_id', $operator->id)
            ->where('file_hash', $fileHash)
            ->where('status', 'completed')
            ->orderByDesc('id')
            ->first();

        if ($existing !== null) {
            return ImportRun::query()->create([
                'operator_id' => $operator->id,
                'api_client_id' => $apiClientId,
                'uploaded_by_user_id' => $actor?->id,
                'type' => 'csv',
                'original_filename' => $filename,
                'file_hash' => $fileHash,
                'mapping_profile' => $profile,
                'status' => 'duplicate',
                'total_rows' => $existing->total_rows,
                'accepted_rows' => $existing->accepted_rows,
                'rejected_rows' => $existing->rejected_rows,
                'duplicate_rows' => $existing->duplicate_rows,
                'errors' => [[
                    'row' => 0,
                    'errors' => ['This file was already imported as run #'.$existing->id],
                ]],
                'started_at' => now(),
                'finished_at' => now(),
            ]);
        }

        $mapping = (array) config('dpcris.import.profiles.'.$profile, config('dpcris.import.profiles.default'));

        $run = ImportRun::query()->create([
            'operator_id' => $operator->id,
            'api_client_id' => $apiClientId,
            'uploaded_by_user_id' => $actor?->id,
            'type' => 'csv',
            'original_filename' => $filename,
            'file_hash' => $fileHash,
            'mapping' => $mapping,
            'mapping_profile' => $profile,
            'status' => 'processing',
            'started_at' => now(),
        ]);

        try {
            [$rows, $headerError] = $this->parse($csvContent, $mapping);
        } catch (Throwable $e) {
            $run->update(['status' => 'failed', 'errors' => [['row' => 0, 'errors' => [$e->getMessage()]]], 'finished_at' => now()]);

            return $run->fresh();
        }

        if ($headerError !== null) {
            $run->update(['status' => 'failed', 'errors' => [['row' => 0, 'errors' => [$headerError]]], 'finished_at' => now()]);

            return $run->fresh();
        }

        $maxRows = (int) config('dpcris.import.max_rows', 2000);
        if (count($rows) > $maxRows) {
            $run->update(['status' => 'failed', 'errors' => [['row' => 0, 'errors' => ['File has more than '.$maxRows.' rows.']]], 'finished_at' => now()]);

            return $run->fresh();
        }

        $districts = District::query()->get()->keyBy(fn (District $d) => mb_strtolower($d->name));
        $accepted = 0;
        $rejected = 0;
        $duplicates = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            try {
                $result = $this->importRow($operator, $row, $rowNumber, $fileHash, $districts, $actor);

                if ($result === 'duplicate') {
                    $duplicates++;
                } else {
                    $accepted++;
                }
            } catch (InvalidArgumentException $e) {
                $rejected++;
                if (count($errors) < 100) {
                    $errors[] = ['row' => $rowNumber, 'errors' => [$e->getMessage()]];
                }
            } catch (DomainException $e) {
                if ($e->getMessage() === 'duplicate_client_uuid') {
                    $duplicates++;
                } else {
                    $rejected++;
                    if (count($errors) < 100) {
                        $errors[] = ['row' => $rowNumber, 'errors' => [$e->getMessage()]];
                    }
                }
            } catch (Throwable $e) {
                $rejected++;
                if (count($errors) < 100) {
                    $errors[] = ['row' => $rowNumber, 'errors' => ['Could not import row: '.$e->getMessage()]];
                }
            }
        }

        $run->update([
            'total_rows' => count($rows),
            'accepted_rows' => $accepted,
            'rejected_rows' => $rejected,
            'duplicate_rows' => $duplicates,
            'errors' => $errors === [] ? null : $errors,
            'status' => 'completed',
            'finished_at' => now(),
        ]);

        $this->audit->log('import.completed', $run, [
            'operator_id' => $operator->id,
            'filename' => $filename,
            'total_rows' => count($rows),
            'accepted_rows' => $accepted,
            'rejected_rows' => $rejected,
            'duplicate_rows' => $duplicates,
        ], $actor?->id, $actor !== null ? 'user' : ($apiClientId !== null ? 'api_client' : 'system'), $actor?->name ?? ($apiClientId !== null ? 'Operator API client' : 'CSV importer'));

        return $run->fresh();
    }

    /**
     * @return array{0: array<int, array<string, mixed>>, 1: string|null}
     */
    private function parse(string $csvContent, array $mapping): array
    {
        $csvContent = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent;
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csvContent);
        rewind($stream);

        $header = fgetcsv($stream, 0, ',', '"', '\\');
        if ($header === false || $header === [null]) {
            fclose($stream);

            return [[], 'CSV file is empty or has no header row.'];
        }

        $header = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $header);
        $required = ['sender_name', 'sender_phone', 'receiver_name', 'receiver_phone', 'origin_district', 'destination_district', 'weight_kg'];
        $present = [];

        foreach ($mapping as $column) {
            if (in_array($column, $header, true)) {
                $present[] = $column;
            }
        }

        $missing = array_diff($required, $present);
        if ($missing !== []) {
            fclose($stream);

            return [[], 'Missing required column(s): '.implode(', ', $missing).'. Expected headers: '.implode(', ', array_values($mapping))];
        }

        $rows = [];
        $rowCount = 0;

        while (($data = fgetcsv($stream, 0, ',', '"', '\\')) !== false) {
            if ($data === [null] || $data === []) {
                continue;
            }

            $rowCount++;

            $assoc = [];
            foreach ($header as $i => $name) {
                $assoc[$name] = isset($data[$i]) ? trim((string) $data[$i]) : '';
            }

            $rows[] = $assoc;

            if ($rowCount > (int) config('dpcris.import.max_rows', 2000)) {
                break;
            }
        }

        fclose($stream);

        return [$rows, null];
    }

    /**
     * @param  array<string, string>  $row
     * @param  Collection<string, District>  $districts
     */
    private function importRow(Operator $operator, array $row, int $rowNumber, string $fileHash, $districts, ?User $actor): string
    {
        $value = function (string $logical) use ($row): string {
            $column = (string) config('dpcris.import.profiles.default.'.$logical, $logical);

            return trim((string) ($row[$column] ?? ''));
        };

        $originName = mb_strtolower($value('origin_district'));
        $destinationName = mb_strtolower($value('destination_district'));
        $origin = $districts->get($originName);
        $destination = $districts->get($destinationName);

        if ($origin === null) {
            throw new InvalidArgumentException('Unknown origin district: "'.$value('origin_district').'".');
        }
        if ($destination === null) {
            throw new InvalidArgumentException('Unknown destination district: "'.$value('destination_district').'".');
        }

        $weight = $value('weight_kg');
        if (! is_numeric($weight) || (float) $weight <= 0) {
            throw new InvalidArgumentException('weight_kg must be a positive number.');
        }

        foreach (['sender_name', 'sender_phone', 'receiver_name', 'receiver_phone'] as $required) {
            if ($value($required) === '') {
                throw new InvalidArgumentException($required.' is required.');
            }
        }

        $serviceType = $value('service_type') !== '' ? $value('service_type') : 'standard';
        if (! in_array($serviceType, ['standard', 'express', 'freight', 'cross_border'], true)) {
            throw new InvalidArgumentException('Unknown service_type: "'.$serviceType.'".');
        }

        $appliedRaw = $value('applied_tariff_mwk');
        if ($appliedRaw !== '' && ! is_numeric($appliedRaw)) {
            throw new InvalidArgumentException('applied_tariff_mwk must be numeric.');
        }

        $clientRef = $value('tracking_id');
        $clientUuid = $clientRef !== ''
            ? $this->registration->uuidFrom('csv:'.$operator->id.':'.$clientRef)
            : $this->registration->uuidFrom('csv:'.$operator->id.':'.$fileHash.':row:'.$rowNumber);

        if (Parcel::query()->where('client_parcel_uuid', $clientUuid)->exists()) {
            return 'duplicate';
        }

        $registeredAt = null;
        if ($value('registered_at') !== '') {
            try {
                $registeredAt = Carbon::parse($value('registered_at'));
            } catch (Throwable) {
                throw new InvalidArgumentException('registered_at is not a valid date.');
            }
        }

        $consentFlag = function (string $logical) use ($value): ?bool {
            $raw = mb_strtolower($value($logical));
            if ($raw === '') {
                return null;
            }

            return in_array($raw, ['1', 'true', 'yes', 'y'], true);
        };

        $consents = [];
        $consentMap = [
            'sender_sms_consent' => ['sender', 'sms'],
            'receiver_sms_consent' => ['receiver', 'sms'],
            'receiver_whatsapp_consent' => ['receiver', 'whatsapp'],
            'receiver_email_consent' => ['receiver', 'email'],
        ];
        foreach ($consentMap as $logical => [$contact, $channel]) {
            $flag = $consentFlag($logical);
            if ($flag !== null) {
                $consents[$contact][$channel] = $flag;
            }
        }

        $data = [
            'operator_id' => $operator->id,
            'sender_name' => $value('sender_name'),
            'sender_phone' => $value('sender_phone'),
            'sender_email' => $value('sender_email') !== '' ? $value('sender_email') : null,
            'receiver_name' => $value('receiver_name'),
            'receiver_phone' => $value('receiver_phone'),
            'receiver_email' => $value('receiver_email') !== '' ? $value('receiver_email') : null,
            'origin_district_id' => $origin->id,
            'destination_district_id' => $destination->id,
            'service_type' => $serviceType,
            'weight_kg' => (float) $weight,
            'applied_tariff_mwk' => $appliedRaw !== '' ? (float) $appliedRaw : null,
            'declared_value_mwk' => is_numeric($value('declared_value_mwk')) ? (float) $value('declared_value_mwk') : null,
        ];

        $this->registration->register(
            data: $data,
            source: 'csv',
            actor: $actor,
            agent: null,
            clientParcelUuid: $clientUuid,
            registeredAt: $registeredAt,
            consents: $consents,
        );

        return 'accepted';
    }
}
