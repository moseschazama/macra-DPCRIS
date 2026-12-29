<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplianceAlert;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\ParcelTrace;
use App\Models\RevenueRecord;
use Illuminate\Support\Carbon;

class ReportingService
{
    /**
     * @return array<string, mixed>
     */
    public function operatorSummary(Operator $operator): array
    {
        $parcels = Parcel::query()->where('operator_id', $operator->id);

        $total = (clone $parcels)->count();
        $terminal = ['collected', 'cancelled', 'returned'];
        $delivered = (clone $parcels)->where('status', 'collected')->count();
        $active = (clone $parcels)->whereNotIn('status', $terminal)->count();
        $delayed = (clone $parcels)->whereNotIn('status', $terminal)->where('service_state', 'delayed')->count();
        $atRisk = (clone $parcels)->whereNotIn('status', $terminal)->where('service_state', 'at_risk')->count();

        $deliveredQuery = (clone $parcels)->whereNotNull('delivered_at')->whereNotNull('commitment_due_at');
        $deliveredWithDue = (clone $deliveredQuery)->count();
        $onTime = (clone $deliveredQuery)->whereColumn('delivered_at', '<=', 'commitment_due_at')->count();
        $late = $deliveredWithDue - $onTime;
        $onTimeRate = $deliveredWithDue > 0 ? round($onTime / $deliveredWithDue * 100, 1) : null;

        $revenueExpected = (float) RevenueRecord::query()->where('operator_id', $operator->id)->sum('expected_amount_mwk');
        $revenueApplied = (float) RevenueRecord::query()->where('operator_id', $operator->id)->sum('applied_amount_mwk');
        $tariffMismatches = (clone $parcels)->where('tariff_mismatch', true)->count();

        $openAlerts = ComplianceAlert::query()->where('operator_id', $operator->id)->whereIn('status', ['open', 'acknowledged', 'escalated'])->count();
        $highAlerts = ComplianceAlert::query()->where('operator_id', $operator->id)->whereIn('status', ['open', 'acknowledged', 'escalated'])->whereIn('severity', ['high', 'critical'])->count();
        $openTraces = ParcelTrace::query()->where('operator_id', $operator->id)->whereNotIn('status', ['closed', 'cancelled'])->count();
        $openComplaints = Complaint::query()->where('operator_id', $operator->id)->whereNotIn('status', ['resolved', 'rejected', 'closed'])->count();

        $latestLicence = $operator->latestLicence();
        $licenceValid = $latestLicence !== null && $latestLicence->isValidAt(now());

        return [
            'operator' => $operator,
            'total_parcels' => $total,
            'delivered_parcels' => $delivered,
            'active_parcels' => $active,
            'delayed_parcels' => $delayed,
            'at_risk_parcels' => $atRisk,
            'delivered_on_time' => $onTime,
            'delivered_late' => $late,
            'on_time_rate' => $onTimeRate,
            'avg_risk_score' => $active > 0 ? round((float) (clone $parcels)->whereNotIn('status', $terminal)->avg('risk_score'), 1) : null,
            'revenue_expected_mwk' => round($revenueExpected, 2),
            'revenue_applied_mwk' => round($revenueApplied, 2),
            'tariff_mismatch_count' => $tariffMismatches,
            'open_alerts' => $openAlerts,
            'high_alerts' => $highAlerts,
            'open_traces' => $openTraces,
            'open_complaints' => $openComplaints,
            'licence_valid' => $licenceValid,
            'licence_expires_at' => $latestLicence?->expires_at?->toDateString(),
            'licence_no' => $latestLicence?->licence_no,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function macraOverview(): array
    {
        $operators = Operator::query()->orderBy('name')->get();

        $terminal = ['collected', 'cancelled', 'returned'];

        $totalParcels = Parcel::query()->count();
        $activeParcels = Parcel::query()->whereNotIn('status', $terminal)->count();
        $delayedParcels = Parcel::query()->whereNotIn('status', $terminal)->where('service_state', 'delayed')->count();
        $atRiskParcels = Parcel::query()->whereNotIn('status', $terminal)->where('service_state', 'at_risk')->count();

        $deliveredQuery = Parcel::query()->whereNotNull('delivered_at')->whereNotNull('commitment_due_at');
        $deliveredWithDue = (clone $deliveredQuery)->count();
        $onTime = (clone $deliveredQuery)->whereColumn('delivered_at', '<=', 'commitment_due_at')->count();
        $onTimeRate = $deliveredWithDue > 0 ? round($onTime / $deliveredWithDue * 100, 1) : null;

        $licenceIssues = 0;
        foreach ($operators as $operator) {
            $licence = $operator->latestLicence();
            if ($licence === null || ! $licence->isValidAt(now())) {
                $licenceIssues++;
            }
        }

        return [
            'operators_count' => $operators->count(),
            'total_parcels' => $totalParcels,
            'active_parcels' => $activeParcels,
            'delayed_parcels' => $delayedParcels,
            'at_risk_parcels' => $atRiskParcels,
            'on_time_rate' => $onTimeRate,
            'open_alerts' => ComplianceAlert::query()->whereIn('status', ['open', 'acknowledged', 'escalated'])->count(),
            'high_alerts' => ComplianceAlert::query()->whereIn('status', ['open', 'acknowledged', 'escalated'])->whereIn('severity', ['high', 'critical'])->count(),
            'open_traces' => ParcelTrace::query()->whereNotIn('status', ['closed', 'cancelled'])->count(),
            'escalated_traces' => ParcelTrace::query()->where('status', 'escalated')->count(),
            'open_complaints' => Complaint::query()->whereNotIn('status', ['resolved', 'rejected', 'closed'])->count(),
            'revenue_expected_mwk' => round((float) RevenueRecord::query()->sum('expected_amount_mwk'), 2),
            'revenue_applied_mwk' => round((float) RevenueRecord::query()->sum('applied_amount_mwk'), 2),
            'tariff_mismatch_count' => Parcel::query()->where('tariff_mismatch', true)->count(),
            'licence_issues' => $licenceIssues,
            'operators' => $operators->map(fn (Operator $operator) => $this->operatorSummary($operator)),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentAuditTrail(int $limit = 10): array
    {
        return AuditLog::query()
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn ($log) => [
                'id' => $log->id,
                'when' => Carbon::instance($log->occurred_at)->toDateTimeString(),
                'actor' => $log->actor_label,
                'action' => $log->action,
                'entity' => $log->entity_type ? class_basename($log->entity_type).'#'.$log->entity_id : null,
            ])
            ->all();
    }
}
