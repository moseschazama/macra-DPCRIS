<?php

namespace App\Services;

use App\Models\ServiceStandard;
use Illuminate\Support\Carbon;

class ServiceStandardResolver
{
    public function resolve(
        int $operatorId,
        ?int $routeId,
        string $serviceType,
        mixed $at = null,
    ): ?ServiceStandard {
        $date = $at ? Carbon::parse($at) : now();

        $base = ServiceStandard::query()
            ->where('active', true)
            ->whereDate('effective_from', '<=', $date->toDateString())
            ->where(function ($q) use ($date) {
                $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date->toDateString());
            })
            ->where(function ($q) use ($operatorId) {
                $q->where('operator_id', $operatorId)->orWhereNull('operator_id');
            })
            ->where(function ($q) use ($serviceType) {
                $q->where('service_type', $serviceType)->orWhereNull('service_type');
            })
            ->where(function ($q) use ($routeId) {
                $q->whereNull('route_id');
                if ($routeId !== null) {
                    $q->orWhere('route_id', $routeId);
                }
            });

        $candidates = $base->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        return $candidates->sortByDesc(function (ServiceStandard $standard) use ($operatorId, $routeId, $serviceType) {
            $score = 0;
            $score += $standard->operator_id !== null ? 100 : 0;
            $score += $standard->route_id !== null ? 50 : 0;
            $score += $standard->service_type !== null ? 25 : 0;

            return [$score, $standard->effective_from->timestamp, $standard->id];
        })->first();
    }

    /**
     * @return array{commitment_hours: int, basis: string, at_risk_ratio: float, stale_after_hours: int, auto_trace_after_hours: int, escalate_after_hours: int, severe_ratio: float}
     */
    public function effectiveParameters(?ServiceStandard $standard): array
    {
        $defaults = config('dpcris.defaults');

        if ($standard === null) {
            return [
                'commitment_hours' => (int) $defaults['commitment_hours'],
                'basis' => 'registered_at',
                'at_risk_ratio' => (float) $defaults['at_risk_ratio'],
                'stale_after_hours' => (int) $defaults['stale_after_hours'],
                'auto_trace_after_hours' => (int) $defaults['auto_trace_after_hours'],
                'escalate_after_hours' => (int) $defaults['escalate_after_hours'],
                'severe_ratio' => (float) $defaults['severe_ratio'],
            ];
        }

        return [
            'commitment_hours' => $standard->commitment_hours,
            'basis' => $standard->basis,
            'at_risk_ratio' => (float) $standard->at_risk_ratio,
            'stale_after_hours' => (int) ($standard->stale_after_hours ?? $defaults['stale_after_hours']),
            'auto_trace_after_hours' => (int) ($standard->auto_trace_after_hours ?? $defaults['auto_trace_after_hours']),
            'escalate_after_hours' => (int) ($standard->escalate_after_hours ?? $defaults['escalate_after_hours']),
            'severe_ratio' => (float) ($standard->severe_ratio ?? $defaults['severe_ratio']),
        ];
    }
}
