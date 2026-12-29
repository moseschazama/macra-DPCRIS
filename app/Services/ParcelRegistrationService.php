<?php

namespace App\Services;

use App\Enums\ParcelEventType;
use App\Models\Agent;
use App\Models\Branch;
use App\Models\Operator;
use App\Models\OperatorLicence;
use App\Models\Parcel;
use App\Models\ParcelLicenceSnapshot;
use App\Models\RevenueRecord;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ParcelRegistrationService
{
    public function __construct(
        private readonly PiiHasher $pii,
        private readonly TariffResolver $tariffs,
        private readonly ServiceStandardResolver $standards,
        private readonly LicensingService $licensing,
        private readonly AuditLogger $audit,
        private readonly NotificationDispatcher $notifications,
        private readonly ParcelEventService $events,
        private readonly ComplianceMonitor $monitor,
    ) {}

    /**
     * Register a parcel: pricing, licence snapshot, revenue record, consent capture and initial event.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, array<string, bool>>  $consents
     */
    public function register(
        array $data,
        string $source = 'dashboard',
        ?User $actor = null,
        ?Agent $agent = null,
        ?string $clientParcelUuid = null,
        ?CarbonInterface $registeredAt = null,
        array $consents = [],
        ?string $registeredEventClientId = null,
        bool $monitor = true,
    ): Parcel {
        $registeredAt = $registeredAt ? Carbon::instance($registeredAt) : now();
        $operatorId = (int) $data['operator_id'];

        if ($clientParcelUuid !== null) {
            $existing = Parcel::query()->where('client_parcel_uuid', $clientParcelUuid)->first();
            if ($existing !== null) {
                if ($existing->operator_id !== $operatorId) {
                    throw new DomainException('duplicate_client_uuid');
                }

                return $existing;
            }
        }

        return DB::transaction(function () use ($data, $source, $actor, $agent, $clientParcelUuid, $registeredAt, $consents, $registeredEventClientId, $monitor, $operatorId): Parcel {
            $operator = Operator::query()->findOrFail($operatorId);
            $originId = (int) $data['origin_district_id'];
            $destinationId = (int) $data['destination_district_id'];
            $serviceType = (string) ($data['service_type'] ?? 'standard');
            $weightKg = round((float) $data['weight_kg'], 3);

            $route = $this->tariffs->routeFor($operatorId, $originId, $destinationId, $serviceType);
            $tariff = $this->tariffs->resolve($operatorId, $originId, $destinationId, $serviceType, $weightKg, $registeredAt);
            $band = $tariff?->weightBand ?? $this->tariffs->bandFor($operatorId, $weightKg);

            $expected = $tariff !== null ? round((float) $tariff->amount_mwk, 2) : null;
            $hasApplied = array_key_exists('applied_tariff_mwk', $data) && $data['applied_tariff_mwk'] !== null && $data['applied_tariff_mwk'] !== '';
            $applied = $hasApplied ? round((float) $data['applied_tariff_mwk'], 2) : (float) ($expected ?? 0);
            $mismatch = $expected !== null && abs($expected - $applied) > 0.009;

            $standard = $this->standards->resolve($operatorId, $route?->id, $serviceType, $registeredAt);
            $params = $this->standards->effectiveParameters($standard);
            $basis = $registeredAt->copy();
            $due = $params['basis'] === 'registered_at' ? $basis->copy()->addHours($params['commitment_hours']) : null;

            $licence = $this->licensing->statusAt($operatorId, $registeredAt);
            $trackingNo = $this->nextTrackingNo((int) $registeredAt->year);

            $agentId = $agent?->id ?? (isset($data['agent_id']) ? (int) $data['agent_id'] : null);
            $branchId = $data['branch_id'] ?? $agent?->branch_id ?? $actor?->branch_id ?? null;

            $originDistrict = (int) $originId;
            $destinationDistrict = (int) $destinationId;

            $parcel = Parcel::query()->create([
                'public_id' => (string) Str::ulid(),
                'tracking_no' => $trackingNo,
                'client_parcel_uuid' => $clientParcelUuid,
                'operator_id' => $operatorId,
                'branch_id' => $branchId,
                'registered_by_agent_id' => $agentId,
                'created_by_user_id' => $actor?->id,
                'sender_name' => trim((string) $data['sender_name']),
                'sender_phone_enc' => $this->pii->encrypt((string) $data['sender_phone']),
                'sender_phone_hash' => $this->pii->hashPhone((string) $data['sender_phone']),
                'sender_email_enc' => $this->pii->encrypt($data['sender_email'] ?? null),
                'sender_email_hash' => ! empty($data['sender_email']) ? $this->pii->hashEmail((string) $data['sender_email']) : null,
                'receiver_name' => trim((string) $data['receiver_name']),
                'receiver_phone_enc' => $this->pii->encrypt((string) $data['receiver_phone']),
                'receiver_phone_hash' => $this->pii->hashPhone((string) $data['receiver_phone']),
                'receiver_email_enc' => $this->pii->encrypt($data['receiver_email'] ?? null),
                'receiver_email_hash' => ! empty($data['receiver_email']) ? $this->pii->hashEmail((string) $data['receiver_email']) : null,
                'origin_district_id' => $originDistrict,
                'destination_district_id' => $destinationDistrict,
                'route_id' => $route?->id,
                'service_type' => $serviceType,
                'weight_kg' => $weightKg,
                'weight_band_id' => $band?->id,
                'declared_value_mwk' => isset($data['declared_value_mwk']) && $data['declared_value_mwk'] !== '' ? round((float) $data['declared_value_mwk'], 2) : null,
                'applied_tariff_mwk' => $applied,
                'expected_tariff_mwk' => $expected,
                'tariff_id' => $tariff?->id,
                'tariff_mismatch' => $mismatch,
                'service_standard_id' => $standard?->id,
                'commitment_basis_at' => $params['basis'] === 'registered_at' ? $basis : null,
                'commitment_due_at' => $due,
                'status' => 'registered',
                'service_state' => 'unassessed',
                'source' => $source,
                'registered_at' => $registeredAt,
            ]);

            $snapshot = ParcelLicenceSnapshot::query()->create([
                'parcel_id' => $parcel->id,
                'operator_id' => $operatorId,
                'operator_licence_id' => $licence['licence_id'],
                'licence_no' => $licence['licence_no'],
                'category' => $licence['category'],
                'status' => $licence['status'],
                'issued_at' => $licence['issued_at'],
                'expires_at' => $licence['expires_at'],
                'source' => $licence['source'],
                'raw_payload_hash' => $licence['raw_payload_hash'],
                'captured_at' => now(),
            ]);

            $parcel->forceFill(['licence_snapshot_id' => $snapshot->id])->save();

            RevenueRecord::query()->create([
                'parcel_id' => $parcel->id,
                'operator_id' => $operatorId,
                'tariff_id' => $tariff?->id,
                'expected_amount_mwk' => $expected ?? $applied,
                'applied_amount_mwk' => $applied,
                'collected_amount_mwk' => 0,
                'balance_mwk' => $applied,
                'status' => 'unverified',
                'currency' => 'MWK',
                'recorded_at' => $registeredAt,
            ]);

            foreach ($consents as $contactType => $channels) {
                if (! in_array($contactType, ['sender', 'receiver'], true) || ! is_array($channels)) {
                    continue;
                }
                foreach (['sms', 'whatsapp', 'email'] as $channel) {
                    if (! array_key_exists($channel, $channels)) {
                        continue;
                    }
                    $this->notifications->recordConsent(
                        $parcel,
                        $contactType,
                        $channel,
                        (bool) $channels[$channel],
                        $source,
                        ['channel' => $source, 'recorded_at' => now()->toIso8601String()],
                    );
                }
            }

            $eventClientId = $registeredEventClientId
                ?: ($clientParcelUuid !== null ? $this->uuidFrom('registered:'.$clientParcelUuid) : (string) Str::uuid());

            $this->events->record($parcel, ParcelEventType::Registered, $registeredAt, [
                'source' => $source,
                'actor_type' => $agent !== null ? 'agent' : ($actor !== null ? 'user' : 'system'),
                'agent_id' => $agentId,
                'user_id' => $actor?->id,
                'branch_id' => $branchId,
                'district_id' => $originDistrict,
                'notes' => 'Parcel registered',
                'client_event_id' => $eventClientId,
                'monitor' => false,
            ]);

            $this->audit->log('parcel.registered', $parcel, [
                'tracking_no' => $trackingNo,
                'operator_id' => $operatorId,
                'source' => $source,
                'tariff_mismatch' => $mismatch,
                'licence_status' => $licence['status'],
                'client_parcel_uuid' => $clientParcelUuid,
            ], $actor?->id, $agent !== null ? 'agent' : ($actor !== null ? 'user' : 'system'), $agent?->user?->name ?? $actor?->name ?? 'System');

            $fresh = $parcel->fresh(['originDistrict', 'destinationDistrict', 'operator', 'serviceStandard', 'licenceSnapshot']);

            $this->notifications->notifyParcelEvent($fresh, ParcelEventType::Registered, $registeredAt);

            if ($monitor) {
                $this->monitor->evaluate($fresh);
            }

            return $parcel->fresh();
        });
    }

    public function uuidFrom(string $seed): string
    {
        $hash = hash('sha256', $seed);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 12, 4),
            substr($hash, 16, 4),
            substr($hash, 20, 12),
        );
    }

    private function nextTrackingNo(int $year): string
    {
        return DB::transaction(function () use ($year): string {
            $key = 'tracking.sequence.'.$year;
            $setting = Setting::query()->where('key', $key)->lockForUpdate()->first();
            $next = $setting !== null ? ((int) ($setting->value['value'] ?? 0)) + 1 : 1;
            Setting::query()->updateOrCreate(['key' => $key], ['group' => 'sequence', 'value' => ['value' => $next]]);

            return sprintf('DP-%d-%06d', $year, $next);
        });
    }

    public function latestLicence(int $operatorId): ?OperatorLicence
    {
        return $this->licensing->statusAt($operatorId)['licence_id'] !== null
            ? OperatorLicence::query()->find($this->licensing->statusAt($operatorId)['licence_id'])
            : null;
    }

    public function defaultBranch(int $operatorId): ?Branch
    {
        return Branch::query()->where('operator_id', $operatorId)->orderBy('id')->first();
    }
}
