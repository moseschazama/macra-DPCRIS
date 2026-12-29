<?php

namespace App\Services;

use App\Enums\ParcelStatus;
use App\Models\AiAction;
use App\Models\Parcel;
use App\Models\RiskAssessment;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class RiskEngine
{
    public function __construct(private readonly ServiceStandardResolver $resolver) {}

    public const RULE_VERSION = 'RM-2026.1';

    public function evaluate(Parcel $parcel, ?CarbonInterface $now = null): RiskAssessment
    {
        $now = $now ? Carbon::instance($now) : now();
        $parcel->loadMissing(['serviceStandard', 'originDistrict', 'destinationDistrict', 'operator']);

        $params = $this->resolver->effectiveParameters($parcel->serviceStandard);
        $weights = config('dpcris.risk.weights');
        $status = $parcel->statusEnum();

        $reasons = [];
        $score = 0.0;
        $inputs = [
            'parcel_id' => $parcel->id,
            'status' => $status->value,
            'last_event_id' => $parcel->last_event_id,
        ];

        if ($status->isTerminal()) {
            $reasons[] = [
                'code' => 'parcel_closed',
                'label' => 'Parcel closed',
                'weight' => 0,
                'score' => 0,
                'detail' => 'Forward-looking delay risk is zero for terminal parcels ('.$status->label().').',
            ];
        } else {
            $commitmentHours = max(1, $params['commitment_hours']);
            $elapsedHours = 0.0;
            $progress = 0.0;

            if ($parcel->commitment_basis_at !== null) {
                $elapsedHours = round(Carbon::instance($parcel->commitment_basis_at)->diffInMinutes($now) / 60, 2);
                $progress = min(1.0, max(0.0, $elapsedHours / $commitmentHours));
            }

            $timeScore = round((float) $weights['time_elapsed'] * $progress, 1);
            $score += $timeScore;
            $inputs['elapsed_hours'] = round($elapsedHours, 1);

            if ($timeScore > 0) {
                $reasons[] = [
                    'code' => 'time_elapsed',
                    'label' => 'Elapsed delivery window',
                    'weight' => (int) $weights['time_elapsed'],
                    'score' => $timeScore,
                    'detail' => sprintf('%.1f of %d committed hours elapsed (%.0f%% of window).', $elapsedHours, $commitmentHours, $progress * 100),
                ];
            }

            $lastEvent = $parcel->lastEvent;
            $lastEventAt = $lastEvent !== null ? Carbon::instance($lastEvent->occurred_at) : Carbon::instance($parcel->registered_at);
            $hoursSinceEvent = max(0.0, round($lastEventAt->diffInMinutes($now) / 60, 2));
            $lastType = $lastEvent?->type;
            $inputs['hours_since_event'] = round($hoursSinceEvent, 1);
            $inputs['last_event_type'] = $lastType;

            $staleAfter = max(1, $params['stale_after_hours']);
            if ($lastType !== 'exception' && $status !== ParcelStatus::Arrived && $hoursSinceEvent >= $staleAfter) {
                $staleScore = (float) $weights['stale_scan'];
                $score += $staleScore;
                $reasons[] = [
                    'code' => 'stale_scan',
                    'label' => 'No scan within standards window',
                    'weight' => (int) $weights['stale_scan'],
                    'score' => $staleScore,
                    'detail' => sprintf('No parcel event for %.1f hours (threshold %d h).', $hoursSinceEvent, $staleAfter),
                ];
            }

            $missingHours = (int) config('dpcris.risk.missing_milestone_hours', 24);
            if ($status === ParcelStatus::Registered && $hoursSinceEvent >= $missingHours) {
                $missingScore = (float) $weights['missing_milestone'];
                $score += $missingScore;
                $reasons[] = [
                    'code' => 'missing_milestone',
                    'label' => 'Dispatch milestone missing',
                    'weight' => (int) $weights['missing_milestone'],
                    'score' => $missingScore,
                    'detail' => sprintf('Still only registered after %.1f hours; expected a dispatch scan within %d h.', $hoursSinceEvent, $missingHours),
                ];
            }

            $history = $this->routeHistory($parcel, $now);
            $inputs['route_history'] = $history;
            if ($history['applicable']) {
                $historyScore = (float) $weights['route_history'];
                $score += $historyScore;
                $reasons[] = [
                    'code' => 'route_history',
                    'label' => 'Route history of late delivery',
                    'weight' => (int) $weights['route_history'],
                    'score' => $historyScore,
                    'detail' => sprintf('%d of %d recent deliveries on this lane exceeded the committed window (%.0f%%).', $history['delayed'], $history['total'], $history['ratio'] * 100),
                ];
            }

            if ($lastType === 'exception' || $status === ParcelStatus::Exception) {
                $exceptionScore = (float) $weights['exception'];
                $score += $exceptionScore;
                $reasons[] = [
                    'code' => 'exception',
                    'label' => 'Delivery exception recorded',
                    'weight' => (int) $weights['exception'],
                    'score' => $exceptionScore,
                    'detail' => 'The latest parcel event is an exception: '.($lastEvent?->notes ?: 'no notes supplied'),
                ];
            }
        }

        $score = (int) min(100, max(0, round($score)));
        $band = match (true) {
            $score >= (int) config('dpcris.risk.bands.high', 75) => 'critical',
            $score >= (int) config('dpcris.risk.bands.elevated', 50) => 'high',
            $score >= (int) config('dpcris.risk.bands.low', 25) => 'elevated',
            default => 'low',
        };

        $inputsHash = hash('sha256', (string) json_encode($inputs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $latest = RiskAssessment::query()
            ->where('parcel_id', $parcel->id)
            ->orderByDesc('id')
            ->first();

        if (
            $latest !== null
            && $latest->inputs_hash === $inputsHash
            && Carbon::instance($latest->evaluated_at)->gt($now->copy()->subMinutes(30))
        ) {
            if ($parcel->risk_score !== $latest->score || $parcel->risk_band !== $latest->band) {
                $parcel->forceFill(['risk_score' => $latest->score, 'risk_band' => $latest->band])->save();
            }

            return $latest;
        }

        $assessment = RiskAssessment::query()->create([
            'parcel_id' => $parcel->id,
            'operator_id' => $parcel->operator_id,
            'score' => $score,
            'band' => $band,
            'rule_version' => self::RULE_VERSION,
            'inputs_hash' => $inputsHash,
            'reasons' => $reasons,
            'evaluated_at' => $now,
        ]);

        $parcel->forceFill(['risk_score' => $score, 'risk_band' => $band])->save();

        AiAction::query()->create([
            'action_type' => 'risk_assessment',
            'actor' => 'automation',
            'entity_type' => Parcel::class,
            'entity_id' => (string) $parcel->id,
            'rule_version' => self::RULE_VERSION,
            'inputs_hash' => $inputsHash,
            'output' => ['score' => $score, 'band' => $band, 'assessment_id' => $assessment->id],
            'explanation' => ['reasons' => $reasons, 'inputs' => $inputs],
            'human_decision' => 'pending',
            'created_at' => $now,
        ]);

        return $assessment;
    }

    /**
     * @return array{total: int, delayed: int, ratio: float, applicable: bool}
     */
    private function routeHistory(Parcel $parcel, Carbon $now): array
    {
        $days = (int) config('dpcris.risk.route_history_days', 90);
        $minimum = (int) config('dpcris.risk.route_history_min_parcels', 5);
        $threshold = (float) config('dpcris.risk.route_history_delay_ratio', 0.25);

        $query = Parcel::query()
            ->where('operator_id', $parcel->operator_id)
            ->where('id', '!=', $parcel->id)
            ->whereNotNull('delivered_at')
            ->whereNotNull('commitment_due_at')
            ->where('delivered_at', '>=', $now->copy()->subDays($days));

        if ($parcel->route_id !== null) {
            $query->where('route_id', $parcel->route_id);
        } else {
            $query->where('origin_district_id', $parcel->origin_district_id)
                ->where('destination_district_id', $parcel->destination_district_id)
                ->where('service_type', $parcel->service_type);
        }

        $total = (clone $query)->count();
        $delayed = (clone $query)->whereColumn('delivered_at', '>', 'commitment_due_at')->count();
        $ratio = $total > 0 ? $delayed / $total : 0.0;

        return [
            'total' => $total,
            'delayed' => $delayed,
            'ratio' => round($ratio, 3),
            'applicable' => $total >= $minimum && $ratio > $threshold,
        ];
    }
}
