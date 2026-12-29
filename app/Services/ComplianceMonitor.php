<?php

namespace App\Services;

use App\Enums\ServiceState;
use App\Models\ComplianceAlert;
use App\Models\Parcel;
use App\Models\RiskAssessment;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class ComplianceMonitor
{
    public function __construct(
        private readonly ServiceStandardEvaluator $evaluator,
        private readonly RiskEngine $risk,
        private readonly AlertService $alerts,
    ) {}

    /**
     * Run service-standard evaluation, delay risk scoring and alert synchronisation for a parcel.
     *
     * @return array{state: ServiceState, assessment: RiskAssessment, alerts: array<int, ComplianceAlert>}
     */
    public function evaluate(Parcel $parcel, ?CarbonInterface $now = null): array
    {
        $now = $now ? Carbon::instance($now) : now();

        $parcel = $parcel->fresh(['serviceStandard', 'licenceSnapshot', 'operator', 'originDistrict', 'destinationDistrict', 'lastEvent']);

        $state = $this->evaluator->evaluate($parcel, $now);
        $parcel->refresh();

        $assessment = $this->risk->evaluate($parcel, $now);
        $parcel->refresh();

        $alerts = $this->alerts->sync($parcel, $assessment, $state, $now);

        return ['state' => $state, 'assessment' => $assessment, 'alerts' => $alerts];
    }
}
