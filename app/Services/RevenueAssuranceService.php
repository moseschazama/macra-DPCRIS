<?php

namespace App\Services;

use App\Models\FeeAssessment;
use App\Models\FeeAssessmentEvent;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\ReconciliationException;
use App\Models\RevenueDeclaration;
use App\Models\RevenueRecord;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Fee assessment and revenue assurance.
 *
 * Regulatory fees are assessed on recorded parcel charges. Declared revenue is
 * compared with recorded charges and parcels, and differences become reviewable
 * exceptions. Every write is idempotent so a repeated run or event never
 * duplicates a fee, a payment or an exception.
 */
class RevenueAssuranceService
{
    public const DEFAULT_FEE_RATE = 2.0;

    public const FEE_BASIS = 'percentage_of_recorded_charges';

    public function __construct(private readonly AuditLogger $audit) {}

    public function normalizePeriod(?string $period): string
    {
        if ($period !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period) === 1) {
            return $period;
        }

        return now()->format('Y-m');
    }

    /**
     * @return array{start: Carbon, end: Carbon}
     */
    public function periodBounds(string $period): array
    {
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $period.'-01 00:00:00')->startOfMonth();

        return ['start' => $start, 'end' => $start->copy()->endOfMonth()];
    }

    public function dueDate(string $period): Carbon
    {
        return $this->periodBounds($period)['end']->copy()->addDays(30)->startOfDay();
    }

    public function feeRate(): float
    {
        $rate = Setting::getValue('fees.assessment_rate', self::DEFAULT_FEE_RATE);

        return is_numeric($rate) ? (float) $rate : self::DEFAULT_FEE_RATE;
    }

    /**
     * Recorded parcel volume and charges for one operator and period.
     *
     * @return array{parcels: int, expected_mwk: float, charges_mwk: float, collected_mwk: float}
     */
    public function recordedTotals(int $operatorId, string $period): array
    {
        $bounds = $this->periodBounds($period);

        $parcels = Parcel::query()
            ->where('operator_id', $operatorId)
            ->whereBetween('registered_at', [$bounds['start'], $bounds['end']])
            ->count();

        $records = RevenueRecord::query()
            ->where('operator_id', $operatorId)
            ->whereBetween('recorded_at', [$bounds['start'], $bounds['end']]);

        return [
            'parcels' => $parcels,
            'expected_mwk' => round((float) (clone $records)->sum('expected_amount_mwk'), 2),
            'charges_mwk' => round((float) (clone $records)->sum('applied_amount_mwk'), 2),
            'collected_mwk' => round((float) (clone $records)->sum('collected_amount_mwk'), 2),
        ];
    }

    /**
     * Create or refresh the fee assessment for one operator and period.
     * Paid amounts and payment references are kept, so a re-run never duplicates a fee.
     */
    public function assessFee(Operator $operator, string $period, ?User $actor = null): FeeAssessment
    {
        $period = $this->normalizePeriod($period);
        $totals = $this->recordedTotals($operator->id, $period);
        $rate = $this->feeRate();
        $assessed = round($totals['charges_mwk'] * $rate / 100, 2);

        $assessment = FeeAssessment::query()->firstOrNew([
            'operator_id' => $operator->id,
            'period' => $period,
        ]);

        if (! $assessment->exists) {
            $assessment->public_id = (string) Str::ulid();
            $assessment->paid_mwk = 0;
            $assessment->source = 'assessment';
        }

        $assessment->fill([
            'fee_basis' => self::FEE_BASIS,
            'rate_percent' => $rate,
            'base_amount_mwk' => $totals['charges_mwk'],
            'assessed_mwk' => $assessed,
            'due_date' => $this->dueDate($period),
        ]);

        $paid = (float) $assessment->paid_mwk;
        $outstanding = max(0, round($assessed - $paid, 2));
        $assessment->outstanding_mwk = $outstanding;
        $assessment->payment_status = $this->statusFor($assessed, $paid, $assessment->payment_status);
        $assessment->save();

        $key = sprintf('fee:%d:assessed:%s:%.2f', $assessment->id, $period, $assessed);
        $this->recordEvent($assessment, 'assessed', $key, [
            'amount_mwk' => $assessed,
            'actor_label' => $actor?->name ?? 'system',
            'body' => sprintf('Fee assessed at %.2f%% of recorded charges (MWK %s).', $rate, number_format($totals['charges_mwk'], 2)),
        ]);

        $this->audit->log('fee.assessed', $assessment, [
            'operator_id' => $operator->id,
            'period' => $period,
            'assessed_mwk' => $assessed,
            'rate_percent' => $rate,
        ], $actor?->id, $actor ? 'user' : 'system', $actor?->name ?? 'system');

        return $assessment;
    }

    /**
     * Record a payment against an assessment. A repeated reference is ignored.
     */
    public function recordPayment(FeeAssessment $assessment, float $amount, ?string $reference, ?User $actor = null): FeeAssessment
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new \DomainException('The payment amount must be greater than zero.');
        }

        $reference = $reference !== null && trim($reference) !== '' ? trim($reference) : null;
        $key = sprintf('fee:%d:payment:%s', $assessment->id, $reference ?? ('amount-'.number_format($amount, 2).'-'.$assessment->paid_mwk));

        if (FeeAssessmentEvent::query()->where('event_key', $key)->exists()) {
            return $assessment->refresh();
        }

        return DB::transaction(function () use ($assessment, $amount, $reference, $actor, $key): FeeAssessment {
            $assessment->paid_mwk = round((float) $assessment->paid_mwk + $amount, 2);
            $assessment->outstanding_mwk = max(0, round((float) $assessment->assessed_mwk - (float) $assessment->paid_mwk, 2));
            $assessment->payment_status = $this->statusFor((float) $assessment->assessed_mwk, (float) $assessment->paid_mwk, null);
            if ($reference !== null) {
                $assessment->payment_reference = $reference;
            }
            $assessment->save();

            $this->recordEvent($assessment, 'payment', $key, [
                'amount_mwk' => $amount,
                'reference' => $reference,
                'actor_label' => $actor?->name ?? 'system',
                'body' => 'Payment recorded'.($reference ? ' with reference '.$reference : '').'.',
            ]);

            $this->audit->log('fee.payment_recorded', $assessment, [
                'amount_mwk' => $amount,
                'reference' => $reference,
                'outstanding_mwk' => (float) $assessment->outstanding_mwk,
            ], $actor?->id, $actor ? 'user' : 'system', $actor?->name ?? 'system');

            return $assessment;
        });
    }

    /**
     * Store or update the operator revenue declaration for a period.
     */
    public function declareRevenue(
        Operator $operator,
        string $period,
        int $parcels,
        float $revenue,
        string $channel = 'manual',
        ?User $actor = null,
    ): RevenueDeclaration {
        $period = $this->normalizePeriod($period);

        $declaration = RevenueDeclaration::query()->firstOrNew([
            'operator_id' => $operator->id,
            'period' => $period,
        ]);

        if (! $declaration->exists) {
            $declaration->public_id = (string) Str::ulid();
        }

        $declaration->fill([
            'declared_parcels' => max(0, $parcels),
            'declared_revenue_mwk' => round(max(0, $revenue), 2),
            'channel' => $channel,
            'submitted_at' => now(),
        ])->save();

        $this->audit->log('revenue.declared', $declaration, [
            'operator_id' => $operator->id,
            'period' => $period,
            'declared_parcels' => $declaration->declared_parcels,
            'declared_revenue_mwk' => (float) $declaration->declared_revenue_mwk,
        ], $actor?->id, $actor ? 'user' : 'system', $actor?->name ?? 'system');

        return $declaration;
    }

    /**
     * Reconcile recorded revenue and parcels with the declaration and the fee.
     * Each difference is stored once, keyed by a fingerprint.
     *
     * @return array{recorded: array<string, mixed>, declaration: ?RevenueDeclaration, assessment: FeeAssessment, exceptions: array<string, int>, rows: array<string, mixed>}
     */
    public function reconcile(Operator $operator, string $period, ?User $actor = null): array
    {
        $period = $this->normalizePeriod($period);
        $assessment = $this->assessFee($operator, $period, $actor);
        $recorded = $this->recordedTotals($operator->id, $period);
        $declaration = RevenueDeclaration::query()
            ->where('operator_id', $operator->id)
            ->where('period', $period)
            ->first();

        $raised = [];

        if ($declaration === null) {
            $this->raise($operator, $period, 'missing_declaration', 'medium', sprintf(
                'Recorded %d parcel(s) and MWK %s of charges, but the operator sent no declaration for %s.',
                $recorded['parcels'],
                number_format($recorded['charges_mwk'], 2),
                $period,
            ), [], ['expected_mwk' => $recorded['charges_mwk']]);
            $raised['missing_declaration'] = 1;
        } else {
            $declaredParcels = (int) $declaration->declared_parcels;
            $declaredRevenue = (float) $declaration->declared_revenue_mwk;
            $volumeVariance = $declaredParcels - $recorded['parcels'];
            $revenueVariance = round($declaredRevenue - $recorded['charges_mwk'], 2);

            if ($volumeVariance !== 0) {
                $this->raise($operator, $period, 'volume_variance', abs($volumeVariance) >= 2 ? 'high' : 'medium', sprintf(
                    'Operator declared %d parcel(s); the registry holds %d parcel(s) for %s.',
                    $declaredParcels,
                    $recorded['parcels'],
                    $period,
                ), [], [
                    'expected_mwk' => $recorded['charges_mwk'],
                    'actual_mwk' => $declaredRevenue,
                    'variance_mwk' => $revenueVariance,
                    'variance_parcels' => $volumeVariance,
                ]);
                $raised['volume_variance'] = 1;
            }

            if (abs($revenueVariance) > 0.009) {
                $this->raise($operator, $period, 'revenue_variance', abs($revenueVariance) >= 5000 ? 'high' : 'medium', sprintf(
                    'Operator declared MWK %s; recorded charges are MWK %s for %s.',
                    number_format($declaredRevenue, 2),
                    number_format($recorded['charges_mwk'], 2),
                    $period,
                ), [], [
                    'expected_mwk' => $recorded['charges_mwk'],
                    'actual_mwk' => $declaredRevenue,
                    'variance_mwk' => $revenueVariance,
                ]);
                $raised['revenue_variance'] = 1;
            }
        }

        $raised['omitted_transaction'] = $this->detectOmitted($operator, $period);
        $raised['duplicate_transaction'] = $this->detectDuplicates($operator, $period);
        $raised['tariff_exception'] = $this->detectTariffExceptions($operator, $period);
        $raised['unpaid_fee'] = $this->detectUnpaidFee($assessment, $operator, $period);

        $open = ReconciliationException::query()
            ->where('operator_id', $operator->id)
            ->where('period', $period)
            ->whereIn('status', ReconciliationException::OPEN_STATUSES)
            ->count();

        $this->audit->log('revenue.reconciled', $operator, [
            'period' => $period,
            'exceptions_raised' => array_sum($raised),
            'open_exceptions' => $open,
        ], $actor?->id, $actor ? 'user' : 'system', $actor?->name ?? 'system');

        return [
            'recorded' => $recorded,
            'declaration' => $declaration,
            'assessment' => $assessment,
            'exceptions' => $raised,
            'open_exceptions' => $open,
            'volume_variance' => $declaration ? (int) $declaration->declared_parcels - $recorded['parcels'] : null,
            'revenue_variance' => $declaration ? round((float) $declaration->declared_revenue_mwk - $recorded['charges_mwk'], 2) : null,
        ];
    }

    /**
     * Change the review status of an exception and keep the audit trail.
     */
    public function reviewException(ReconciliationException $exception, string $status, ?string $note, User $actor): ReconciliationException
    {
        if (! in_array($status, ['open', 'under_review', 'resolved', 'accepted'], true)) {
            throw new \DomainException('Unknown review status.');
        }

        $exception->status = $status;
        $exception->review_note = $note !== null && trim($note) !== '' ? trim($note) : $exception->review_note;
        $exception->reviewer_user_id = $actor->id;
        $exception->resolved_at = in_array($status, ['resolved', 'accepted'], true) ? now() : null;
        $exception->save();

        $this->audit->log('reconciliation.exception_reviewed', $exception, [
            'status' => $status,
            'note' => $exception->review_note,
        ], $actor->id, 'user', $actor->name);

        return $exception;
    }

    /**
     * MACRA view of all operators for one period.
     *
     * @return array{period: string, operators: array<int, array<string, mixed>>, totals: array<string, float|int>}
     */
    public function overview(string $period): array
    {
        $period = $this->normalizePeriod($period);
        $operators = Operator::query()->orderBy('name')->get();
        $rows = [];
        $totals = [
            'recorded_parcels' => 0,
            'declared_parcels' => 0,
            'expected_mwk' => 0.0,
            'charges_mwk' => 0.0,
            'declared_revenue_mwk' => 0.0,
            'assessed_mwk' => 0.0,
            'paid_mwk' => 0.0,
            'outstanding_mwk' => 0.0,
            'open_exceptions' => 0,
            'revenue_variance_mwk' => 0.0,
        ];

        foreach ($operators as $operator) {
            $recorded = $this->recordedTotals($operator->id, $period);
            $declaration = RevenueDeclaration::query()
                ->where('operator_id', $operator->id)
                ->where('period', $period)
                ->first();
            $assessment = FeeAssessment::query()
                ->where('operator_id', $operator->id)
                ->where('period', $period)
                ->first();
            $openExceptions = ReconciliationException::query()
                ->where('operator_id', $operator->id)
                ->where('period', $period)
                ->whereIn('status', ReconciliationException::OPEN_STATUSES)
                ->count();

            $declaredParcels = $declaration?->declared_parcels;
            $declaredRevenue = $declaration !== null ? (float) $declaration->declared_revenue_mwk : null;

            $rows[] = [
                'operator' => $operator,
                'recorded_parcels' => $recorded['parcels'],
                'declared_parcels' => $declaredParcels,
                'volume_variance' => $declaredParcels !== null ? (int) $declaredParcels - $recorded['parcels'] : null,
                'expected_mwk' => $recorded['expected_mwk'],
                'charges_mwk' => $recorded['charges_mwk'],
                'declared_revenue_mwk' => $declaredRevenue,
                'revenue_variance_mwk' => $declaredRevenue !== null ? round($declaredRevenue - $recorded['charges_mwk'], 2) : null,
                'assessment' => $assessment,
                'assessed_mwk' => $assessment !== null ? (float) $assessment->assessed_mwk : 0.0,
                'paid_mwk' => $assessment !== null ? (float) $assessment->paid_mwk : 0.0,
                'outstanding_mwk' => $assessment !== null ? (float) $assessment->outstanding_mwk : 0.0,
                'payment_status' => $assessment?->payment_status,
                'open_exceptions' => $openExceptions,
            ];

            $totals['recorded_parcels'] += $recorded['parcels'];
            $totals['declared_parcels'] += (int) ($declaredParcels ?? 0);
            $totals['expected_mwk'] += $recorded['expected_mwk'];
            $totals['charges_mwk'] += $recorded['charges_mwk'];
            $totals['declared_revenue_mwk'] += (float) ($declaredRevenue ?? 0);
            $totals['assessed_mwk'] += $assessment !== null ? (float) $assessment->assessed_mwk : 0.0;
            $totals['paid_mwk'] += $assessment !== null ? (float) $assessment->paid_mwk : 0.0;
            $totals['outstanding_mwk'] += $assessment !== null ? (float) $assessment->outstanding_mwk : 0.0;
            $totals['open_exceptions'] += $openExceptions;
            $totals['revenue_variance_mwk'] += $declaredRevenue !== null ? $declaredRevenue - $recorded['charges_mwk'] : 0.0;
        }

        $totals['revenue_variance_mwk'] = round($totals['revenue_variance_mwk'], 2);

        return ['period' => $period, 'operators' => $rows, 'totals' => $totals];
    }

    /**
     * Periods that hold recorded revenue data, newest first.
     *
     * @return array<int, string>
     */
    public function availablePeriods(): array
    {
        $periods = RevenueRecord::query()
            ->whereNotNull('recorded_at')
            ->orderByDesc('recorded_at')
            ->limit(200)
            ->pluck('recorded_at')
            ->map(fn ($date) => Carbon::parse($date)->format('Y-m'))
            ->unique()
            ->values()
            ->all();

        return $periods !== [] ? $periods : [now()->format('Y-m')];
    }

    private function statusFor(float $assessed, float $paid, ?string $current): string
    {
        if ($current === 'waived') {
            return 'waived';
        }
        if ($paid >= $assessed && $assessed > 0) {
            return 'paid';
        }
        if ($paid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function raise(
        Operator $operator,
        string $period,
        string $type,
        string $severity,
        string $description,
        array $extra,
        array $attributes = [],
    ): ?ReconciliationException {
        $subject = $attributes['subject'] ?? '';
        $fingerprint = sha1(implode('|', [$type, $operator->id, $period, $subject]));

        $existing = ReconciliationException::query()->where('fingerprint', $fingerprint)->first();
        if ($existing !== null) {
            // Keep the officer's review status; refresh the figures only.
            $existing->fill(array_merge([
                'expected_mwk' => $attributes['expected_mwk'] ?? null,
                'actual_mwk' => $attributes['actual_mwk'] ?? null,
                'variance_mwk' => $attributes['variance_mwk'] ?? null,
                'variance_parcels' => $attributes['variance_parcels'] ?? null,
                'severity' => $severity,
                'description' => $description,
            ], $extra));
            $existing->save();

            return $existing;
        }

        return ReconciliationException::query()->create(array_merge([
            'public_id' => (string) Str::ulid(),
            'reference' => 'EXC-'.strtoupper(substr($fingerprint, 0, 8)),
            'operator_id' => $operator->id,
            'period' => $period,
            'type' => $type,
            'severity' => $severity,
            'parcel_id' => $attributes['parcel_id'] ?? null,
            'expected_mwk' => $attributes['expected_mwk'] ?? null,
            'actual_mwk' => $attributes['actual_mwk'] ?? null,
            'variance_mwk' => $attributes['variance_mwk'] ?? null,
            'variance_parcels' => $attributes['variance_parcels'] ?? null,
            'description' => $description,
            'status' => 'open',
            'detected_at' => now(),
            'fingerprint' => $fingerprint,
        ], $extra));
    }

    private function detectOmitted(Operator $operator, string $period): int
    {
        $bounds = $this->periodBounds($period);
        $parcels = Parcel::query()
            ->where('operator_id', $operator->id)
            ->whereBetween('registered_at', [$bounds['start'], $bounds['end']])
            ->whereDoesntHave('revenueRecord')
            ->limit(50)
            ->get();

        foreach ($parcels as $parcel) {
            $this->raise(
                $operator,
                $period,
                'omitted_transaction',
                'high',
                sprintf('Parcel %s is registered but has no revenue record.', $parcel->tracking_no),
                [],
                [
                    'subject' => 'parcel:'.$parcel->id,
                    'parcel_id' => $parcel->id,
                    'expected_mwk' => $parcel->expected_tariff_mwk,
                    'actual_mwk' => 0,
                    'variance_mwk' => $parcel->expected_tariff_mwk !== null ? -1 * (float) $parcel->expected_tariff_mwk : null,
                ],
            );
        }

        return $parcels->count();
    }

    private function detectDuplicates(Operator $operator, string $period): int
    {
        $bounds = $this->periodBounds($period);

        $groups = Parcel::query()
            ->selectRaw('sender_phone_hash, receiver_phone_hash, service_type, weight_kg, count(*) as total')
            ->where('operator_id', $operator->id)
            ->whereBetween('registered_at', [$bounds['start'], $bounds['end']])
            ->groupBy('sender_phone_hash', 'receiver_phone_hash', 'service_type', 'weight_kg')
            ->having('total', '>', 1)
            ->limit(50)
            ->get();

        $count = 0;
        foreach ($groups as $group) {
            $parcels = Parcel::query()
                ->where('operator_id', $operator->id)
                ->where('sender_phone_hash', $group->sender_phone_hash)
                ->where('receiver_phone_hash', $group->receiver_phone_hash)
                ->where('service_type', $group->service_type)
                ->where('weight_kg', $group->weight_kg)
                ->whereBetween('registered_at', [$bounds['start'], $bounds['end']])
                ->orderBy('registered_at')
                ->get();
            if ($parcels->count() < 2) {
                continue;
            }
            $first = $parcels->first();
            $last = $parcels->last();
            $windowSeconds = $first->registered_at?->diffInSeconds($last->registered_at);

            // Only same sender, receiver, service and weight inside one hour.
            if ($windowSeconds === null || $windowSeconds > 3600) {
                continue;
            }

            $amount = (float) $parcels->sum('applied_tariff_mwk');
            $this->raise(
                $operator,
                $period,
                'duplicate_transaction',
                'medium',
                sprintf(
                    '%d parcels in %s share sender, receiver, service and weight within %d minute(s): %s.',
                    $parcels->count(),
                    $period,
                    (int) round($windowSeconds / 60),
                    $parcels->pluck('tracking_no')->implode(', '),
                ),
                [],
                [
                    'subject' => 'parcels:'.implode(',', $parcels->pluck('id')->all()),
                    'parcel_id' => $first->id,
                    'expected_mwk' => $first->applied_tariff_mwk,
                    'actual_mwk' => $amount,
                    'variance_mwk' => round($amount - (float) $first->applied_tariff_mwk, 2),
                    'variance_parcels' => max(1, $parcels->count() - 1),
                ],
            );
            $count++;
        }

        return $count;
    }

    private function detectTariffExceptions(Operator $operator, string $period): int
    {
        $bounds = $this->periodBounds($period);
        $parcels = Parcel::query()
            ->where('operator_id', $operator->id)
            ->whereBetween('registered_at', [$bounds['start'], $bounds['end']])
            ->where('tariff_mismatch', true)
            ->limit(50)
            ->get();

        foreach ($parcels as $parcel) {
            $expected = (float) ($parcel->expected_tariff_mwk ?? $parcel->applied_tariff_mwk);
            $applied = (float) $parcel->applied_tariff_mwk;
            $variance = round($applied - $expected, 2);

            $this->raise(
                $operator,
                $period,
                'tariff_exception',
                $variance > 0 ? 'high' : 'medium',
                sprintf(
                    'Parcel %s was charged MWK %s; the tariff expects MWK %s (%s).',
                    $parcel->tracking_no,
                    number_format($applied, 2),
                    number_format($expected, 2),
                    $variance > 0 ? 'overcharge' : 'undercharge',
                ),
                [],
                [
                    'subject' => 'parcel:'.$parcel->id,
                    'parcel_id' => $parcel->id,
                    'expected_mwk' => $expected,
                    'actual_mwk' => $applied,
                    'variance_mwk' => $variance,
                ],
            );
        }

        return $parcels->count();
    }

    private function detectUnpaidFee(FeeAssessment $assessment, Operator $operator, string $period): int
    {
        if (! $assessment->isOverdue()) {
            return 0;
        }

        $this->raise(
            $operator,
            $period,
            'unpaid_fee',
            'high',
            sprintf(
                'MWK %s of the %s fee is unpaid after the due date %s.',
                number_format((float) $assessment->outstanding_mwk, 2),
                $period,
                $assessment->due_date?->toDateString(),
            ),
            [],
            [
                'expected_mwk' => $assessment->assessed_mwk,
                'actual_mwk' => $assessment->paid_mwk,
                'variance_mwk' => $assessment->outstanding_mwk,
            ],
        );

        return 1;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function recordEvent(FeeAssessment $assessment, string $type, string $key, array $attributes): void
    {
        FeeAssessmentEvent::query()->firstOrCreate(
            ['event_key' => $key],
            array_merge([
                'fee_assessment_id' => $assessment->id,
                'type' => $type,
                'occurred_at' => now(),
            ], $attributes),
        );
    }
}
