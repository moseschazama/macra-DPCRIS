<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\Operator;
use App\Models\Parcel;
use App\Services\CsvImporter;
use App\Services\LicensingService;
use App\Services\ParcelRegistrationService;
use App\Support\Mask;
use App\Support\ParcelEventLabel;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ConnectorController extends Controller
{
    public function storeParcel(Request $request, ParcelRegistrationService $registration): JsonResponse
    {
        $client = $this->client($request);
        $operator = $this->operator($client);

        $data = $request->validate([
            'client_parcel_uuid' => ['nullable', 'uuid'],
            'sender_name' => ['required', 'string', 'max:150'],
            'sender_phone' => ['required', 'string', 'max:40'],
            'sender_email' => ['nullable', 'email', 'max:150'],
            'receiver_name' => ['required', 'string', 'max:150'],
            'receiver_phone' => ['required', 'string', 'max:40'],
            'receiver_email' => ['nullable', 'email', 'max:150'],
            'origin_district_id' => ['required', 'integer', 'exists:districts,id'],
            'destination_district_id' => ['required', 'integer', 'exists:districts,id'],
            'service_type' => ['required', 'in:standard,express,freight,cross_border'],
            'weight_kg' => ['required', 'numeric', 'min:0.001', 'max:1000'],
            'applied_tariff_mwk' => ['nullable', 'numeric', 'min:0'],
            'declared_value_mwk' => ['nullable', 'numeric', 'min:0'],
            'registered_at' => ['nullable', 'date'],
            'consents' => ['nullable', 'array'],
            'consents.sender.sms' => ['nullable', 'boolean'],
            'consents.sender.whatsapp' => ['nullable', 'boolean'],
            'consents.sender.email' => ['nullable', 'boolean'],
            'consents.receiver.sms' => ['nullable', 'boolean'],
            'consents.receiver.whatsapp' => ['nullable', 'boolean'],
            'consents.receiver.email' => ['nullable', 'boolean'],
        ]);

        $consents = [];
        foreach ((array) ($data['consents'] ?? []) as $contact => $channels) {
            if (! in_array($contact, ['sender', 'receiver'], true) || ! is_array($channels)) {
                continue;
            }
            foreach ($channels as $channel => $value) {
                if (in_array($channel, ['sms', 'whatsapp', 'email'], true)) {
                    $consents[$contact][$channel] = (bool) $value;
                }
            }
        }

        $idempotencyKey = (string) $request->header('Idempotency-Key', '');
        $clientUuid = $data['client_parcel_uuid']
            ?? (Str::isUuid($idempotencyKey) ? $idempotencyKey : null);

        if ($clientUuid !== null) {
            $existing = Parcel::query()->where('client_parcel_uuid', $clientUuid)->first();

            if ($existing !== null) {
                if ($existing->operator_id !== $operator->id) {
                    return response()->json([
                        'error' => 'duplicate_client_uuid',
                        'message' => 'This client_parcel_uuid is already used by another operator.',
                    ], 409);
                }

                return response()->json([
                    'created' => false,
                    'parcel' => $this->parcelSummary($existing),
                ], 200);
            }
        }

        $registeredAt = ! empty($data['registered_at']) ? Carbon::parse($data['registered_at']) : null;
        $data['operator_id'] = $operator->id;

        try {
            $parcel = $registration->register(
                data: $data,
                source: 'api',
                actor: null,
                agent: null,
                clientParcelUuid: $clientUuid,
                registeredAt: $registeredAt,
                consents: $consents,
            );
        } catch (DomainException $e) {
            return response()->json(['error' => $e->getMessage(), 'message' => 'Parcel could not be registered.'], 409);
        }

        return response()->json([
            'created' => true,
            'parcel' => $this->parcelSummary($parcel),
        ], 201);
    }

    public function importCsv(Request $request, CsvImporter $importer): JsonResponse
    {
        $client = $this->client($request);
        $operator = $this->operator($client);

        $request->validate([
            'file' => ['nullable', 'file', 'max:2048', 'mimes:csv,txt'],
            'profile' => ['nullable', 'string', 'max:60'],
        ]);

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            if ($file === null) {
                return response()->json(['error' => 'missing_file', 'message' => 'No file was uploaded.'], 422);
            }
            $content = (string) file_get_contents($file->getRealPath());
            $filename = $file->getClientOriginalName();
        } else {
            $content = (string) $request->getContent();
            $filename = (string) ($request->header('X-Filename') ?: 'api-upload.csv');
        }

        if (trim($content) === '') {
            return response()->json([
                'error' => 'empty_payload',
                'message' => 'Upload a CSV file in the "file" field or send raw CSV as the request body.',
            ], 422);
        }

        $run = $importer->import(
            operator: $operator,
            csvContent: $content,
            filename: $filename,
            actor: null,
            apiClientId: $client->id,
            profile: (string) ($request->input('profile') ?? 'default'),
        );

        return response()->json([
            'import_run_id' => $run->id,
            'status' => $run->status,
            'total_rows' => $run->total_rows,
            'accepted_rows' => $run->accepted_rows,
            'rejected_rows' => $run->rejected_rows,
            'duplicate_rows' => $run->duplicate_rows,
            'errors' => $run->errors ?? [],
        ], $run->status === 'failed' ? 422 : 201);
    }

    public function showParcel(Request $request, string $trackingNo): JsonResponse
    {
        $client = $this->client($request);
        $operator = $this->operator($client);

        $parcel = Parcel::query()
            ->with(['originDistrict', 'destinationDistrict', 'operator', 'lastEvent'])
            ->where('operator_id', $operator->id)
            ->where('tracking_no', strtoupper(trim($trackingNo)))
            ->first();

        if ($parcel === null) {
            return response()->json(['error' => 'not_found', 'message' => 'Parcel not found for this operator.'], 404);
        }

        $events = $parcel->events()->with('district')->get();

        return response()->json([
            'parcel' => array_merge($this->parcelSummary($parcel), [
                'sender' => [
                    'name' => $parcel->sender_name,
                    'phone' => Mask::phone($parcel->sender_phone),
                    'email' => Mask::email($parcel->sender_email),
                ],
                'receiver' => [
                    'name' => $parcel->receiver_name,
                    'phone' => Mask::phone($parcel->receiver_phone),
                    'email' => Mask::email($parcel->receiver_email),
                ],
                'timeline' => $events->map(fn ($event) => [
                    'type' => $event->type,
                    'label' => ParcelEventLabel::for($event->type),
                    'occurred_at' => $event->occurred_at?->toIso8601String(),
                    'district' => $event->district?->name,
                    'notes' => $event->notes,
                ])->values(),
            ]),
        ]);
    }

    public function licence(Request $request, LicensingService $licensing): JsonResponse
    {
        $client = $this->client($request);
        $operator = $this->operator($client);

        $status = $licensing->statusAt($operator);
        $licence = $operator->latestLicence();
        $coverage = $licence?->raw_payload['coverage'] ?? [];

        return response()->json([
            'operator' => $operator->only(['id', 'name', 'short_code']),
            'licence' => [
                'licence_no' => $status['licence_no'],
                'category' => $status['category'],
                'status' => $status['status'],
                'valid' => $status['valid'],
                'issued_at' => $status['issued_at'],
                'expires_at' => $status['expires_at'],
                'source' => $status['source'],
                'coverage' => $coverage,
                'covers_cross_border' => $licensing->coversServiceType($operator, 'cross_border'),
                'last_synced_at' => $licence?->last_synced_at?->toIso8601String(),
            ],
        ]);
    }

    private function client(Request $request): ApiClient
    {
        $client = $request->attributes->get('api_client');
        abort_unless($client instanceof ApiClient, 401, 'API client authentication failed.');

        return $client;
    }

    private function operator(ApiClient $client): Operator
    {
        if ($client->operator_id === null) {
            return $this->fail(403, 'client_not_linked', 'This API client is not linked to an operator.');
        }

        $operator = $client->operator;
        if ($operator === null || $operator->status !== 'active') {
            return $this->fail(403, 'operator_inactive', 'The operator linked to this API client is not active.');
        }

        return $operator;
    }

    private function fail(int $status, string $code, string $message): never
    {
        abort(response()->json(['error' => $code, 'message' => $message], $status));
    }

    /**
     * @return array<string, mixed>
     */
    private function parcelSummary(Parcel $parcel): array
    {
        $parcel->loadMissing(['originDistrict', 'destinationDistrict', 'operator']);

        return [
            'tracking_no' => $parcel->tracking_no,
            'public_id' => $parcel->public_id,
            'client_parcel_uuid' => $parcel->client_parcel_uuid,
            'operator' => $parcel->operator?->only(['name', 'short_code']),
            'origin' => $parcel->originDistrict?->name,
            'destination' => $parcel->destinationDistrict?->name,
            'service_type' => $parcel->service_type,
            'weight_kg' => (float) $parcel->weight_kg,
            'status' => $parcel->status,
            'status_label' => $parcel->statusEnum()->label(),
            'service_state' => $parcel->service_state,
            'risk_band' => $parcel->risk_band,
            'expected_tariff_mwk' => $parcel->expected_tariff_mwk !== null ? (float) $parcel->expected_tariff_mwk : null,
            'applied_tariff_mwk' => (float) $parcel->applied_tariff_mwk,
            'tariff_mismatch' => (bool) $parcel->tariff_mismatch,
            'registered_at' => $parcel->registered_at?->toIso8601String(),
            'commitment_due_at' => $parcel->commitment_due_at?->toIso8601String(),
            'delivered_at' => $parcel->delivered_at?->toIso8601String(),
        ];
    }
}
