<?php

namespace App\Services;

use App\Models\ParcelEvent;

class IntegrityVerifier
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{ok: bool, checked: int, broken_at: int|null}
     */
    public function audit(): array
    {
        return $this->audit->verifyChain();
    }

    /**
     * Recompute every parcel's event hash chain.
     *
     * @return array{ok: bool, checked_parcels: int, checked_events: int, broken_parcels: array<int, int>}
     */
    public function parcels(): array
    {
        $checkedParcels = 0;
        $checkedEvents = 0;
        $broken = [];

        $parcelIds = ParcelEvent::query()->distinct()->pluck('parcel_id');

        foreach ($parcelIds as $parcelId) {
            $checkedParcels++;
            $previous = null;
            $ok = true;

            foreach (ParcelEvent::query()->where('parcel_id', $parcelId)->orderBy('sequence')->cursor() as $event) {
                $checkedEvents++;

                if ($event->prev_hash !== $previous || ! $event->verifyHash()) {
                    $ok = false;
                    break;
                }

                $previous = $event->hash;
            }

            if (! $ok) {
                $broken[] = (int) $parcelId;
            }
        }

        return [
            'ok' => $broken === [],
            'checked_parcels' => $checkedParcels,
            'checked_events' => $checkedEvents,
            'broken_parcels' => $broken,
        ];
    }

    /**
     * @return array{audit: array<string, mixed>, parcels: array<string, mixed>, ok: bool}
     */
    public function all(): array
    {
        $audit = $this->audit();
        $parcels = $this->parcels();

        return ['audit' => $audit, 'parcels' => $parcels, 'ok' => $audit['ok'] && $parcels['ok']];
    }
}
