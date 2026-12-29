<?php

namespace App\Services;

use App\Enums\ParcelEventType;
use App\Models\Parcel;
use App\Models\ParcelEvent;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ParcelEventService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotificationDispatcher $notifications,
        private readonly ComplianceMonitor $monitor,
    ) {}

    /**
     * Append an event to the parcel's hash chain, update the projection and run compliance checks.
     *
     * @param  array<string, mixed>  $options  source, actor_type, agent_id, user_id, branch_id, district_id, latitude, longitude, notes, client_event_id, payload, monitor
     */
    public function record(Parcel $parcel, ParcelEventType|string $type, ?CarbonInterface $occurredAt = null, array $options = []): ParcelEvent
    {
        $type = $type instanceof ParcelEventType ? $type : ParcelEventType::from($type);
        $occurredAt = $occurredAt ? Carbon::instance($occurredAt) : now();
        $clientEventId = $options['client_event_id'] ?? (string) Str::uuid();
        $source = $options['source'] ?? 'dashboard';

        return DB::transaction(function () use ($parcel, $type, $occurredAt, $options, $clientEventId, $source): ParcelEvent {
            $fresh = Parcel::query()->whereKey($parcel->id)->lockForUpdate()->firstOrFail();

            $existing = ParcelEvent::query()
                ->where('operator_id', $fresh->operator_id)
                ->where('client_event_id', $clientEventId)
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            if ($fresh->isTerminal() && $type !== ParcelEventType::Registered) {
                throw new DomainException('parcel_closed');
            }

            $last = ParcelEvent::query()->where('parcel_id', $fresh->id)->orderByDesc('sequence')->first();
            $sequence = ($last?->sequence ?? 0) + 1;

            $data = [
                'parcel_id' => $fresh->id,
                'operator_id' => $fresh->operator_id,
                'client_event_id' => $clientEventId,
                'type' => $type->value,
                'occurred_at' => $occurredAt,
                'received_at' => now(),
                'source' => $source,
                'actor_type' => $options['actor_type'] ?? 'system',
                'agent_id' => $options['agent_id'] ?? null,
                'user_id' => $options['user_id'] ?? null,
                'branch_id' => $options['branch_id'] ?? $fresh->branch_id,
                'district_id' => $options['district_id'] ?? null,
                'latitude' => $options['latitude'] ?? null,
                'longitude' => $options['longitude'] ?? null,
                'notes' => $options['notes'] ?? null,
                'payload' => $options['payload'] ?? null,
                'sequence' => $sequence,
                'prev_hash' => $last?->hash,
                'created_at' => now(),
            ];

            $data['hash'] = ParcelEvent::hashFor($data, $last?->hash);

            $event = ParcelEvent::query()->create($data);

            $updates = [
                'status' => $type->status()->value,
                'status_updated_at' => $occurredAt,
                'last_event_id' => $event->id,
            ];

            if ($type === ParcelEventType::Collected) {
                $updates['delivered_at'] = $occurredAt;
            }

            if ($fresh->commitment_basis_at === null && $type !== ParcelEventType::Registered) {
                $standard = $fresh->serviceStandard;
                if ($standard !== null && $standard->basis !== 'registered_at') {
                    $basis = $occurredAt->copy();
                    $updates['commitment_basis_at'] = $basis;
                    $updates['commitment_due_at'] = $basis->copy()->addHours($standard->commitment_hours);
                }
            }

            $fresh->forceFill($updates)->save();

            $this->audit->log('parcel.event_recorded', $event, [
                'parcel_id' => $fresh->id,
                'type' => $type->value,
                'sequence' => $sequence,
                'source' => $source,
                'client_event_id' => $clientEventId,
            ]);

            if ($type !== ParcelEventType::Registered) {
                $fresh->loadMissing(['originDistrict', 'destinationDistrict', 'operator']);
                $this->notifications->notifyParcelEvent($fresh, $type, $occurredAt);
            }

            if (($options['monitor'] ?? true) !== false) {
                $this->monitor->evaluate($fresh);
            }

            return $event->fresh();
        });
    }
}
