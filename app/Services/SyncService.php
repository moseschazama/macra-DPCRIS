<?php

namespace App\Services;

use App\Enums\ParcelEventType;
use App\Models\Agent;
use App\Models\Parcel;
use App\Models\ParcelEvent;
use App\Models\SyncBatch;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SyncService
{
    public function __construct(
        private readonly ParcelRegistrationService $registration,
        private readonly ParcelEventService $events,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Idempotent batch sync for offline field-agent captures.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function sync(Agent $agent, array $payload, ?string $ip = null): array
    {
        $batchId = isset($payload['batch_id']) && Str::isUuid((string) $payload['batch_id'])
            ? (string) $payload['batch_id']
            : (string) Str::uuid();

        $existingBatch = SyncBatch::query()
            ->where('batch_id', $batchId)
            ->where('agent_id', $agent->id)
            ->where('operator_id', $agent->operator_id)
            ->first();

        if ($existingBatch !== null) {
            $stored = is_array($existingBatch->response_summary) ? $existingBatch->response_summary : [];

            return [
                'batch_id' => $existingBatch->batch_id,
                'received_at' => $existingBatch->received_at?->toIso8601String(),
                'summary' => $stored['summary'] ?? [
                    'events_received' => $existingBatch->events_received,
                    'accepted' => $existingBatch->accepted,
                    'duplicates' => $existingBatch->duplicates,
                    'rejected' => $existingBatch->rejected,
                ],
                'parcels' => $stored['parcels'] ?? [],
                'events' => $stored['events'] ?? [],
                'duplicate_batch' => true,
            ];
        }

        $parcelItems = is_array($payload['parcels'] ?? null) ? $payload['parcels'] : [];
        $eventItems = is_array($payload['events'] ?? null) ? $payload['events'] : [];

        $maxEvents = (int) config('dpcris.sync.max_events_per_batch', 200);
        $total = count($parcelItems) + count($eventItems);

        if ($total > $maxEvents) {
            return [
                'batch_id' => $batchId,
                'summary' => ['events_received' => $total, 'accepted' => 0, 'duplicates' => 0, 'rejected' => $total],
                'parcels' => [],
                'events' => [],
                'error' => 'batch_too_large',
                'message' => 'A batch may contain at most '.$maxEvents.' items.',
            ];
        }

        $receivedAt = now();
        $parcelResults = [];
        $eventResults = [];
        $accepted = 0;
        $duplicates = 0;
        $rejected = 0;

        $consentMap = [
            'sender.sms' => ['sender', 'sms'],
            'sender.whatsapp' => ['sender', 'whatsapp'],
            'sender.email' => ['sender', 'email'],
            'receiver.sms' => ['receiver', 'sms'],
            'receiver.whatsapp' => ['receiver', 'whatsapp'],
            'receiver.email' => ['receiver', 'email'],
        ];

        foreach ($parcelItems as $index => $item) {
            if (! is_array($item)) {
                $parcelResults[] = ['index' => $index, 'status' => 'rejected', 'errors' => ['Invalid parcel payload.']];
                $rejected++;

                continue;
            }

            $consents = [];
            foreach ((array) ($item['consents'] ?? []) as $key => $value) {
                if (isset($consentMap[$key])) {
                    [$contact, $channel] = $consentMap[$key];
                    $consents[$contact][$channel] = (bool) $value;
                }
            }

            $validator = Validator::make($item, [
                'client_parcel_uuid' => ['required', 'uuid'],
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
            ]);

            if ($validator->fails()) {
                $parcelResults[] = [
                    'index' => $index,
                    'client_parcel_uuid' => $item['client_parcel_uuid'] ?? null,
                    'status' => 'rejected',
                    'errors' => $validator->errors()->all(),
                ];
                $rejected++;

                continue;
            }

            $clientUuid = (string) $item['client_parcel_uuid'];
            $existing = Parcel::query()
                ->where('operator_id', $agent->operator_id)
                ->where('client_parcel_uuid', $clientUuid)
                ->first();

            if ($existing !== null) {
                $parcelResults[] = [
                    'index' => $index,
                    'client_parcel_uuid' => $clientUuid,
                    'status' => 'duplicate',
                    'parcel_id' => $existing->id,
                    'tracking_no' => $existing->tracking_no,
                    'public_id' => $existing->public_id,
                ];
                $duplicates++;

                continue;
            }

            try {
                $registeredAt = ! empty($item['registered_at']) ? Carbon::parse((string) $item['registered_at']) : now();

                $data = $item;
                $data['operator_id'] = $agent->operator_id;
                $data['branch_id'] = $item['branch_id'] ?? $agent->branch_id;

                $parcel = $this->registration->register(
                    data: $data,
                    source: 'pwa',
                    actor: $agent->user,
                    agent: $agent,
                    clientParcelUuid: $clientUuid,
                    registeredAt: $registeredAt,
                    consents: $consents,
                );

                $registeredEvent = ParcelEvent::query()
                    ->where('parcel_id', $parcel->id)
                    ->where('type', 'registered')
                    ->orderBy('sequence')
                    ->first();

                $parcelResults[] = [
                    'index' => $index,
                    'client_parcel_uuid' => $clientUuid,
                    'status' => 'accepted',
                    'parcel_id' => $parcel->id,
                    'tracking_no' => $parcel->tracking_no,
                    'public_id' => $parcel->public_id,
                    'registered_event_id' => $registeredEvent?->id,
                ];
                $accepted++;
            } catch (DomainException $e) {
                $parcelResults[] = [
                    'index' => $index,
                    'client_parcel_uuid' => $clientUuid,
                    'status' => 'rejected',
                    'errors' => [$e->getMessage()],
                ];
                $rejected++;
            }
        }

        $allowedTypes = array_values(array_diff(ParcelEventType::values(), [ParcelEventType::Registered->value]));

        foreach ($eventItems as $index => $item) {
            if (! is_array($item)) {
                $eventResults[] = ['index' => $index, 'status' => 'rejected', 'errors' => ['Invalid event payload.']];
                $rejected++;

                continue;
            }

            $validator = Validator::make($item, [
                'client_event_id' => ['required', 'uuid'],
                'type' => ['required', 'in:'.implode(',', $allowedTypes)],
                'occurred_at' => ['required', 'date'],
                'tracking_no' => ['nullable', 'string', 'max:30'],
                'client_parcel_uuid' => ['nullable', 'uuid'],
                'notes' => ['nullable', 'string', 'max:500'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'],
                'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            ]);

            if ($validator->fails()) {
                $eventResults[] = [
                    'index' => $index,
                    'client_event_id' => $item['client_event_id'] ?? null,
                    'status' => 'rejected',
                    'errors' => $validator->errors()->all(),
                ];
                $rejected++;

                continue;
            }

            if (empty($item['tracking_no']) && empty($item['client_parcel_uuid'])) {
                $eventResults[] = [
                    'index' => $index,
                    'client_event_id' => $item['client_event_id'],
                    'status' => 'rejected',
                    'errors' => ['Either tracking_no or client_parcel_uuid is required.'],
                ];
                $rejected++;

                continue;
            }

            $parcelQuery = Parcel::query()->where('operator_id', $agent->operator_id);
            if (! empty($item['tracking_no'])) {
                $parcelQuery->where('tracking_no', $item['tracking_no']);
            } else {
                $parcelQuery->where('client_parcel_uuid', $item['client_parcel_uuid']);
            }
            $parcel = $parcelQuery->first();

            if ($parcel === null) {
                $eventResults[] = [
                    'index' => $index,
                    'client_event_id' => $item['client_event_id'],
                    'status' => 'rejected',
                    'errors' => ['parcel_not_found'],
                ];
                $rejected++;

                continue;
            }

            $existingEvent = ParcelEvent::query()
                ->where('operator_id', $agent->operator_id)
                ->where('client_event_id', $item['client_event_id'])
                ->first();

            if ($existingEvent !== null) {
                $eventResults[] = [
                    'index' => $index,
                    'client_event_id' => $item['client_event_id'],
                    'status' => 'duplicate',
                    'parcel_id' => $parcel->id,
                    'tracking_no' => $parcel->tracking_no,
                    'event_id' => $existingEvent->id,
                    'sequence' => $existingEvent->sequence,
                ];
                $duplicates++;

                continue;
            }

            try {
                $event = $this->events->record($parcel, (string) $item['type'], Carbon::parse((string) $item['occurred_at']), [
                    'source' => 'pwa',
                    'actor_type' => 'agent',
                    'agent_id' => $agent->id,
                    'branch_id' => $item['branch_id'] ?? $agent->branch_id,
                    'district_id' => $item['district_id'] ?? null,
                    'latitude' => $item['latitude'] ?? null,
                    'longitude' => $item['longitude'] ?? null,
                    'notes' => $item['notes'] ?? null,
                    'client_event_id' => $item['client_event_id'],
                ]);

                $eventResults[] = [
                    'index' => $index,
                    'client_event_id' => $item['client_event_id'],
                    'status' => 'accepted',
                    'parcel_id' => $parcel->id,
                    'tracking_no' => $parcel->tracking_no,
                    'event_id' => $event->id,
                    'sequence' => $event->sequence,
                ];
                $accepted++;
            } catch (DomainException $e) {
                $eventResults[] = [
                    'index' => $index,
                    'client_event_id' => $item['client_event_id'],
                    'status' => 'rejected',
                    'errors' => [$e->getMessage()],
                ];
                $rejected++;
            }
        }

        $summary = [
            'events_received' => $total,
            'accepted' => $accepted,
            'duplicates' => $duplicates,
            'rejected' => $rejected,
        ];

        SyncBatch::query()->create([
            'batch_id' => $batchId,
            'agent_id' => $agent->id,
            'operator_id' => $agent->operator_id,
            'device_uuid' => is_string($payload['device_uuid'] ?? null) ? Str::limit($payload['device_uuid'], 120, '') : null,
            'events_received' => $total,
            'accepted' => $accepted,
            'duplicates' => $duplicates,
            'rejected' => $rejected,
            'received_at' => $receivedAt,
            'response_summary' => ['summary' => $summary, 'parcels' => $parcelResults, 'events' => $eventResults],
            'ip' => $ip,
        ]);

        $this->audit->log('sync.completed', null, [
            'batch_id' => $batchId,
            'agent_id' => $agent->id,
            'operator_id' => $agent->operator_id,
            'summary' => $summary,
        ], $agent->user_id, 'agent', $agent->user?->name ?? 'Field agent');

        return [
            'batch_id' => $batchId,
            'received_at' => $receivedAt->toIso8601String(),
            'summary' => $summary,
            'parcels' => $parcelResults,
            'events' => $eventResults,
        ];
    }
}
