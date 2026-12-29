<?php

namespace App\Services;

use App\Enums\AlertSeverity;
use App\Enums\AlertStatus;
use App\Enums\ParcelStatus;
use App\Enums\ServiceState;
use App\Models\ComplianceAlert;
use App\Models\Parcel;
use App\Models\RiskAssessment;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AlertService
{
    public function __construct(
        private readonly TraceService $traces,
        private readonly AuditLogger $audit,
        private readonly LicensingService $licensing,
        private readonly ServiceStandardResolver $standards,
    ) {}

    /**
     * Derive/refresh compliance alerts for a parcel from the latest evaluation.
     *
     * @return array<int, ComplianceAlert>
     */
    public function sync(Parcel $parcel, ?RiskAssessment $assessment, ServiceState $state, ?CarbonInterface $now = null): array
    {
        $now = $now ? Carbon::instance($now) : now();
        $parcel->loadMissing(['serviceStandard', 'licenceSnapshot', 'operator', 'lastEvent']);
        $params = $this->standards->effectiveParameters($parcel->serviceStandard);
        $status = $parcel->statusEnum();
        $terminal = $status->isTerminal();

        $candidates = [];

        if (! $terminal && $assessment !== null && $assessment->score >= 50) {
            $candidates[] = [
                'type' => 'delay_risk',
                'rule_code' => 'SL-01',
                'severity' => $assessment->band === 'critical' ? AlertSeverity::Critical : AlertSeverity::High,
                'title' => sprintf('Delay risk: %s confidence (%d/100)', $assessment->band, $assessment->score),
                'explanation' => [
                    'assessment_id' => $assessment->id,
                    'score' => $assessment->score,
                    'band' => $assessment->band,
                    'rule_version' => $assessment->rule_version,
                    'reasons' => $assessment->reasons,
                ],
                'assessment_id' => $assessment->id,
                'trace' => $assessment->band === 'critical',
            ];
        }

        if ($state === ServiceState::Delayed && ! $terminal) {
            $commitmentHours = max(1, $params['commitment_hours']);
            $elapsed = $parcel->commitment_basis_at !== null
                ? round(Carbon::instance($parcel->commitment_basis_at)->diffInMinutes($now) / 60, 2)
                : null;
            $severe = $elapsed !== null && $elapsed >= $commitmentHours * $params['severe_ratio'];

            $candidates[] = [
                'type' => 'standard_breach',
                'rule_code' => 'SL-03',
                'severity' => $severe ? AlertSeverity::Critical : AlertSeverity::High,
                'title' => sprintf('Service standard breached: %s h elapsed vs %d h commitment', $elapsed ?? '?', $commitmentHours),
                'explanation' => [
                    'service_standard_id' => $parcel->service_standard_id,
                    'commitment_hours' => $commitmentHours,
                    'hours_elapsed' => $elapsed,
                    'due_at' => $parcel->commitment_due_at?->toIso8601String(),
                ],
                'assessment_id' => $assessment?->id,
                'trace' => true,
            ];
        }

        $lastEvent = $parcel->lastEvent;
        $lastEventAt = $lastEvent !== null ? Carbon::instance($lastEvent->occurred_at) : Carbon::instance($parcel->registered_at);
        $hoursSinceEvent = max(0.0, round($lastEventAt->diffInMinutes($now) / 60, 2));
        $staleAfter = max(1, $params['stale_after_hours']);

        if (! $terminal && $lastEvent?->type !== 'exception' && $status !== ParcelStatus::Arrived && $status !== ParcelStatus::Exception && $hoursSinceEvent >= $staleAfter) {
            $candidates[] = [
                'type' => 'stale_scan',
                'rule_code' => 'SL-02',
                'severity' => $hoursSinceEvent >= $staleAfter * 2 ? AlertSeverity::High : AlertSeverity::Medium,
                'title' => sprintf('Stale tracking: no scan for %.1f hours', $hoursSinceEvent),
                'explanation' => [
                    'last_event_type' => $lastEvent?->type,
                    'last_event_at' => $lastEventAt->toIso8601String(),
                    'hours_since_event' => $hoursSinceEvent,
                    'stale_after_hours' => $staleAfter,
                ],
                'assessment_id' => $assessment?->id,
                'trace' => true,
            ];
        }

        $missingHours = (int) config('dpcris.risk.missing_milestone_hours', 24);
        if ($status === ParcelStatus::Registered && $hoursSinceEvent >= $missingHours) {
            $candidates[] = [
                'type' => 'missing_milestone',
                'rule_code' => 'OD-01',
                'severity' => AlertSeverity::Medium,
                'title' => sprintf('Dispatch milestone missing after %.1f hours', $hoursSinceEvent),
                'explanation' => [
                    'registered_at' => $parcel->registered_at?->toIso8601String(),
                    'hours_since_registration' => $hoursSinceEvent,
                    'expected' => 'Dispatched scan within '.$missingHours.' hours',
                ],
                'assessment_id' => $assessment?->id,
                'trace' => true,
            ];
        }

        if (! $terminal && ($lastEvent?->type === 'exception' || $status === ParcelStatus::Exception)) {
            $candidates[] = [
                'type' => 'exception_reported',
                'rule_code' => 'OD-05',
                'severity' => AlertSeverity::High,
                'title' => 'Delivery exception reported',
                'explanation' => [
                    'event_id' => $lastEvent?->id,
                    'notes' => $lastEvent?->notes,
                    'occurred_at' => $lastEvent?->occurred_at?->toIso8601String(),
                ],
                'assessment_id' => $assessment?->id,
                'trace' => true,
            ];
        }

        $snapshot = $parcel->licenceSnapshot;
        if ($snapshot !== null) {
            if ($snapshot->status !== 'valid') {
                $expired = $snapshot->status === 'expired';
                $candidates[] = [
                    'type' => $expired ? 'licence_expired' : 'licence_invalid',
                    'rule_code' => 'LN-01',
                    'severity' => $expired ? AlertSeverity::Critical : AlertSeverity::High,
                    'title' => $expired
                        ? 'Operator licence expired on '.$snapshot->expires_at?->toDateString()
                        : 'Operator licence not valid ('.$snapshot->status.') at registration',
                    'explanation' => [
                        'licence_no' => $snapshot->licence_no,
                        'licence_status' => $snapshot->status,
                        'expires_at' => $snapshot->expires_at?->toDateString(),
                        'licence_snapshot_id' => $snapshot->id,
                    ],
                    'assessment_id' => $assessment?->id,
                    'trace' => $expired,
                ];
            } elseif (strtolower($parcel->service_type) === 'cross_border' && ! $this->licensing->coversServiceType($parcel->operator_id, $parcel->service_type)) {
                $candidates[] = [
                    'type' => 'licence_not_covered',
                    'rule_code' => 'LN-02',
                    'severity' => AlertSeverity::Medium,
                    'title' => 'Operator licence does not cover cross-border services',
                    'explanation' => [
                        'licence_no' => $snapshot->licence_no,
                        'category' => $snapshot->category,
                        'service_type' => $parcel->service_type,
                    ],
                    'assessment_id' => $assessment?->id,
                    'trace' => true,
                ];
            }
        }

        if ($parcel->tariff_mismatch) {
            $candidates[] = [
                'type' => 'tariff_mismatch',
                'rule_code' => 'TR-01',
                'severity' => AlertSeverity::High,
                'title' => sprintf('Tariff mismatch: applied MWK %s vs approved MWK %s', number_format((float) $parcel->applied_tariff_mwk, 2), number_format((float) $parcel->expected_tariff_mwk, 2)),
                'explanation' => [
                    'applied_tariff_mwk' => (float) $parcel->applied_tariff_mwk,
                    'expected_tariff_mwk' => (float) $parcel->expected_tariff_mwk,
                    'tariff_id' => $parcel->tariff_id,
                ],
                'assessment_id' => $assessment?->id,
                'trace' => true,
            ];
        }

        $alerts = [];

        foreach ($candidates as $candidate) {
            $alert = $this->upsert($parcel, $candidate, $now);
            $alerts[] = $alert;

            if ($candidate['trace'] && $alert->trace_id === null) {
                $this->ensureTrace($parcel, $alert);
            }
        }

        return $alerts;
    }

    /**
     * @param  array<string, mixed>  $candidate
     */
    private function upsert(Parcel $parcel, array $candidate, Carbon $now): ComplianceAlert
    {
        $existing = ComplianceAlert::query()
            ->where('parcel_id', $parcel->id)
            ->where('type', $candidate['type'])
            ->whereIn('status', ['open', 'acknowledged', 'escalated'])
            ->orderByDesc('id')
            ->first();

        if ($existing !== null) {
            $currentSeverity = AlertSeverity::tryFrom($existing->severity) ?? AlertSeverity::Low;
            $incomingSeverity = $candidate['severity'];
            $escalated = $incomingSeverity->rank() > $currentSeverity->rank();

            $existing->update([
                'last_detected_at' => $now,
                'detected_count' => $existing->detected_count + 1,
                'severity' => $escalated ? $incomingSeverity->value : $existing->severity,
                'title' => $candidate['title'],
                'explanation' => $candidate['explanation'],
                'risk_assessment_id' => $candidate['assessment_id'] ?? $existing->risk_assessment_id,
            ]);

            if ($escalated) {
                $existing->actions()->create([
                    'actor_type' => 'system',
                    'action' => 'severity_escalated',
                    'note' => sprintf('Severity raised from %s to %s', $currentSeverity->value, $incomingSeverity->value),
                    'created_at' => $now,
                ]);
            }

            return $existing->fresh();
        }

        $alert = ComplianceAlert::query()->create([
            'public_id' => (string) Str::ulid(),
            'operator_id' => $parcel->operator_id,
            'parcel_id' => $parcel->id,
            'type' => $candidate['type'],
            'severity' => $candidate['severity']->value,
            'rule_code' => $candidate['rule_code'],
            'title' => $candidate['title'],
            'explanation' => $candidate['explanation'],
            'risk_assessment_id' => $candidate['assessment_id'] ?? null,
            'dedupe_key' => $candidate['type'].':'.$parcel->id,
            'status' => AlertStatus::Open->value,
            'first_detected_at' => $now,
            'last_detected_at' => $now,
            'detected_count' => 1,
        ]);

        $alert->actions()->create([
            'actor_type' => 'system',
            'action' => 'detected',
            'note' => $alert->title,
            'metadata' => ['rule_code' => $alert->rule_code],
            'created_at' => $now,
        ]);

        $this->audit->log('alert.created', $alert, [
            'parcel_id' => $parcel->id,
            'type' => $alert->type,
            'severity' => $alert->severity,
            'rule_code' => $alert->rule_code,
        ], null, 'system', 'Automation');

        return $alert;
    }

    private function ensureTrace(Parcel $parcel, ComplianceAlert $alert): void
    {
        $trace = $this->traces->openAutoTrace($parcel, $alert, $alert->title);

        $alert->update(['trace_id' => $trace->id]);
        $alert->actions()->create([
            'actor_type' => 'system',
            'action' => 'auto_trace_linked',
            'note' => 'Trace '.$trace->reference.' opened automatically',
            'metadata' => ['trace_reference' => $trace->reference],
            'created_at' => now(),
        ]);
    }

    public function acknowledge(ComplianceAlert $alert, User $user, ?string $note = null): ComplianceAlert
    {
        abort_unless($alert->statusEnum()->isActive(), 422, 'Alert is not active.');

        $alert->update([
            'status' => AlertStatus::Acknowledged->value,
            'acknowledged_by' => $user->id,
            'acknowledged_at' => now(),
        ]);

        $this->recordAction($alert, $user, 'acknowledged', $note);

        return $alert->fresh();
    }

    public function resolve(ComplianceAlert $alert, User $user, string $note): ComplianceAlert
    {
        abort_unless($alert->statusEnum()->isActive(), 422, 'Alert is not active.');

        $alert->update([
            'status' => AlertStatus::Resolved->value,
            'resolved_by' => $user->id,
            'resolved_at' => now(),
            'resolution_note' => $note,
        ]);

        $this->recordAction($alert, $user, 'resolved', $note);

        $trace = $alert->trace;
        if ($trace !== null && $trace->isOpen()) {
            $this->traces->close($trace, $user, 'resolved', 'Linked alert resolved: '.$note);
        }

        return $alert->fresh();
    }

    public function override(ComplianceAlert $alert, User $user, string $reason): ComplianceAlert
    {
        abort_unless($alert->statusEnum()->isActive(), 422, 'Alert is not active.');
        abort_if(trim($reason) === '', 422, 'An override reason is required.');

        $alert->update([
            'status' => AlertStatus::Overridden->value,
            'overridden_by' => $user->id,
            'overridden_at' => now(),
            'override_reason' => $reason,
        ]);

        $this->recordAction($alert, $user, 'overridden', $reason);

        return $alert->fresh();
    }

    private function recordAction(ComplianceAlert $alert, User $user, string $action, ?string $note): void
    {
        $alert->actions()->create([
            'actor_type' => 'user',
            'user_id' => $user->id,
            'action' => $action,
            'note' => $note,
            'created_at' => now(),
        ]);

        $this->audit->log('alert.'.$action, $alert, [
            'parcel_id' => $alert->parcel_id,
            'type' => $alert->type,
            'note' => $note,
        ]);
    }
}
