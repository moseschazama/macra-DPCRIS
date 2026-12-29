<?php

namespace Tests\Feature;

use App\Models\FeeAssessment;
use App\Models\FeeAssessmentEvent;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\ReconciliationException;
use App\Models\User;
use App\Services\RevenueAssuranceService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevenueAssuranceTest extends TestCase
{
    use RefreshDatabase;

    private RevenueAssuranceService $revenue;

    private Operator $operator;

    private string $period;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->revenue = app(RevenueAssuranceService::class);
        $this->operator = Operator::query()->where('short_code', 'MKC')->firstOrFail();
        $this->period = $this->revenue->availablePeriods()[0];
    }

    public function test_fee_is_assessed_on_recorded_charges_and_a_repeat_run_does_not_duplicate_it(): void
    {
        $totals = $this->revenue->recordedTotals($this->operator->id, $this->period);
        $this->assertGreaterThan(0, $totals['charges_mwk']);

        $first = $this->revenue->assessFee($this->operator, $this->period);
        $second = $this->revenue->assessFee($this->operator, $this->period);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, FeeAssessment::query()->count());
        $this->assertEqualsWithDelta(round($totals['charges_mwk'] * 0.02, 2), (float) $second->assessed_mwk, 0.01);
        $this->assertSame('unpaid', $second->payment_status);
        $this->assertSame(1, FeeAssessmentEvent::query()->where('type', 'assessed')->count());
    }

    public function test_a_repeated_payment_reference_is_recorded_once(): void
    {
        $assessment = $this->revenue->assessFee($this->operator, $this->period);
        $half = round((float) $assessment->assessed_mwk / 2, 2);

        $this->revenue->recordPayment($assessment, $half, 'MACRA-PAY-001');
        $this->revenue->recordPayment($assessment, $half, 'MACRA-PAY-001');

        $assessment->refresh();

        $this->assertEqualsWithDelta($half, (float) $assessment->paid_mwk, 0.01);
        $this->assertSame('partial', $assessment->payment_status);
        $this->assertSame(1, FeeAssessmentEvent::query()->where('type', 'payment')->count());

        $this->revenue->recordPayment($assessment, (float) $assessment->outstanding_mwk, 'MACRA-PAY-002');
        $assessment->refresh();

        $this->assertSame('paid', $assessment->payment_status);
        $this->assertEqualsWithDelta(0.0, (float) $assessment->outstanding_mwk, 0.01);
    }

    public function test_reconciliation_raises_volume_and_revenue_variances_once(): void
    {
        $recorded = $this->revenue->recordedTotals($this->operator->id, $this->period);

        $this->revenue->declareRevenue(
            $this->operator,
            $this->period,
            $recorded['parcels'] - 1,
            $recorded['charges_mwk'] - 5000,
        );

        $this->revenue->reconcile($this->operator, $this->period);
        $countAfterFirstRun = ReconciliationException::query()->count();

        $this->revenue->reconcile($this->operator, $this->period);

        $this->assertSame($countAfterFirstRun, ReconciliationException::query()->count());
        $this->assertDatabaseHas('reconciliation_exceptions', [
            'operator_id' => $this->operator->id,
            'period' => $this->period,
            'type' => 'volume_variance',
            'status' => 'open',
        ]);
        $this->assertDatabaseHas('reconciliation_exceptions', [
            'operator_id' => $this->operator->id,
            'period' => $this->period,
            'type' => 'revenue_variance',
        ]);

        $variance = ReconciliationException::query()->where('type', 'revenue_variance')->firstOrFail();
        $this->assertEqualsWithDelta(-5000.0, (float) $variance->variance_mwk, 0.01);
    }

    public function test_missing_declaration_and_omitted_transaction_are_detected(): void
    {
        $parcel = Parcel::query()->where('operator_id', $this->operator->id)->firstOrFail();
        $parcel->revenueRecord()->delete();

        $result = $this->revenue->reconcile($this->operator, $this->period);

        $this->assertSame(1, $result['exceptions']['missing_declaration']);
        $this->assertDatabaseHas('reconciliation_exceptions', [
            'type' => 'missing_declaration',
            'operator_id' => $this->operator->id,
        ]);
        $this->assertDatabaseHas('reconciliation_exceptions', [
            'type' => 'omitted_transaction',
            'parcel_id' => $parcel->id,
        ]);
    }

    public function test_officer_review_keeps_the_note_and_closes_the_exception(): void
    {
        $this->revenue->declareRevenue($this->operator, $this->period, 1, 1);
        $this->revenue->reconcile($this->operator, $this->period);

        $officer = User::query()->where('email', 'macra.officer@dpcris.mw')->firstOrFail();
        $exception = ReconciliationException::query()->where('type', 'revenue_variance')->firstOrFail();

        $this->revenue->reviewException($exception, 'resolved', 'Operator resubmitted the declaration.', $officer);
        $exception->refresh();

        $this->assertSame('resolved', $exception->status);
        $this->assertSame($officer->id, $exception->reviewer_user_id);
        $this->assertSame('Operator resubmitted the declaration.', $exception->review_note);
        $this->assertNotNull($exception->resolved_at);
    }

    public function test_macra_officer_sees_the_fee_and_revenue_screens(): void
    {
        $officer = User::query()->where('email', 'macra.officer@dpcris.mw')->firstOrFail();
        $this->revenue->reconcile($this->operator, $this->period);

        $this->actingAs($officer)
            ->withSession(['mfa_passed_at' => now()->toIso8601String()])
            ->get(route('macra.revenue.index', ['period' => $this->period]))
            ->assertOk()
            ->assertSee('Fee assessment and revenue assurance')
            ->assertSee($this->operator->name);

        $this->actingAs($officer)
            ->withSession(['mfa_passed_at' => now()->toIso8601String()])
            ->get(route('macra.revenue.show', ['operator' => $this->operator, 'period' => $this->period]))
            ->assertOk()
            ->assertSee('Reconciliation exceptions')
            ->assertSee('Fee event ledger');
    }

    public function test_officer_can_assess_declare_and_reconcile_from_the_screen(): void
    {
        $officer = User::query()->where('email', 'macra.officer@dpcris.mw')->firstOrFail();
        $session = ['mfa_passed_at' => now()->toIso8601String()];
        $recorded = $this->revenue->recordedTotals($this->operator->id, $this->period);

        $this->actingAs($officer)->withSession($session)
            ->post(route('macra.revenue.assess', $this->operator), ['period' => $this->period])
            ->assertRedirect();

        $this->actingAs($officer)->withSession($session)
            ->post(route('macra.revenue.declaration', $this->operator), [
                'period' => $this->period,
                'declared_parcels' => $recorded['parcels'],
                'declared_revenue_mwk' => $recorded['charges_mwk'],
            ])
            ->assertRedirect();

        $this->actingAs($officer)->withSession($session)
            ->post(route('macra.revenue.reconcile', $this->operator), ['period' => $this->period])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('fee_assessments', ['operator_id' => $this->operator->id, 'period' => $this->period]);
        $this->assertDatabaseHas('revenue_declarations', ['operator_id' => $this->operator->id, 'period' => $this->period]);
        $this->assertDatabaseMissing('reconciliation_exceptions', [
            'operator_id' => $this->operator->id,
            'period' => $this->period,
            'type' => 'revenue_variance',
        ]);
    }

    public function test_operator_admin_cannot_manage_macra_fees(): void
    {
        $operatorAdmin = User::query()->where('email', 'admin@mkc.mock')->firstOrFail();

        $this->actingAs($operatorAdmin)->get(route('macra.revenue.index'))->assertForbidden();
    }
}
