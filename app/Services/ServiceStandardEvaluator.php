<?php

namespace App\Services;

use App\Enums\ParcelStatus;
use App\Enums\ServiceState;
use App\Models\Parcel;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class ServiceStandardEvaluator
{
    public function __construct(private readonly ServiceStandardResolver $resolver) {}

    public function evaluate(Parcel $parcel, ?CarbonInterface $now = null): ServiceState
    {
        $now = $now ? Carbon::instance($now) : now();
        $params = $this->resolver->effectiveParameters($parcel->serviceStandard);

        $due = $parcel->commitment_due_at !== null ? Carbon::instance($parcel->commitment_due_at) : null;
        $basis = $parcel->commitment_basis_at !== null ? Carbon::instance($parcel->commitment_basis_at) : null;
        $status = $parcel->statusEnum();

        $state = ServiceState::Unassessed;
        $hoursElapsed = null;

        if (in_array($status, [ParcelStatus::Cancelled, ParcelStatus::Returned], true)) {
            $state = ServiceState::Unassessed;
        } elseif ($due !== null && $basis !== null) {
            $stopAt = null;

            if ($parcel->delivered_at !== null) {
                $stopAt = Carbon::instance($parcel->delivered_at);
            } elseif ($status === ParcelStatus::Arrived && $parcel->status_updated_at !== null) {
                $stopAt = Carbon::instance($parcel->status_updated_at);
            }

            $reference = $stopAt ?? $now;
            $hoursElapsed = round($basis->diffInMinutes($reference) / 60, 2);
            $commitment = max(1, $params['commitment_hours']);

            if ($stopAt !== null) {
                $state = $stopAt->lessThanOrEqualTo($due) ? ServiceState::OnTime : ServiceState::Delayed;
            } elseif ($now->greaterThan($due)) {
                $state = ServiceState::Delayed;
            } elseif ($hoursElapsed / $commitment >= $params['at_risk_ratio']) {
                $state = ServiceState::AtRisk;
            } else {
                $state = ServiceState::OnTime;
            }
        }

        $latest = $parcel->evaluations()->orderByDesc('id')->first();
        $shouldRecord = $latest === null
            || $latest->state !== $state->value
            || Carbon::instance($latest->evaluated_at)->lt($now->copy()->subMinutes(30));

        if ($shouldRecord) {
            $parcel->evaluations()->create([
                'operator_id' => $parcel->operator_id,
                'service_standard_id' => $parcel->service_standard_id,
                'state' => $state->value,
                'due_at' => $due,
                'hours_elapsed' => $hoursElapsed,
                'inputs' => [
                    'status' => $parcel->status,
                    'commitment_hours' => $params['commitment_hours'],
                    'at_risk_ratio' => $params['at_risk_ratio'],
                    'evaluated_at' => $now->toIso8601String(),
                ],
                'evaluated_at' => $now,
            ]);
        }

        if ($parcel->service_state !== $state->value) {
            $parcel->forceFill(['service_state' => $state->value])->save();
        }

        return $state;
    }
}
