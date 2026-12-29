<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\FeeAssessment;
use App\Models\Operator;
use App\Models\ReconciliationException;
use App\Services\RevenueAssuranceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class RevenueController extends Controller
{
    public function index(Request $request, RevenueAssuranceService $revenue): View
    {
        $periods = $revenue->availablePeriods();
        $period = $revenue->normalizePeriod((string) $request->query('period', $periods[0] ?? now()->format('Y-m')));
        $overview = $revenue->overview($period);

        $exceptions = ReconciliationException::query()
            ->with(['operator', 'parcel'])
            ->where('period', $period)
            ->whereIn('status', ReconciliationException::OPEN_STATUSES)
            ->orderByRaw("case severity when 'critical' then 0 when 'high' then 1 when 'medium' then 2 else 3 end")
            ->orderByDesc('detected_at')
            ->limit(25)
            ->get();

        $exceptionCounts = ReconciliationException::query()
            ->selectRaw('type, count(*) as total')
            ->where('period', $period)
            ->whereIn('status', ReconciliationException::OPEN_STATUSES)
            ->groupBy('type')
            ->pluck('total', 'type');

        return view('macra.revenue.index', compact('periods', 'period', 'overview', 'exceptions', 'exceptionCounts'));
    }

    public function show(Request $request, Operator $operator, RevenueAssuranceService $revenue): View
    {
        $periods = $revenue->availablePeriods();
        $period = $revenue->normalizePeriod((string) $request->query('period', $periods[0] ?? now()->format('Y-m')));

        $assessment = FeeAssessment::query()
            ->with(['events' => fn ($query) => $query->orderByDesc('occurred_at')])
            ->where('operator_id', $operator->id)
            ->where('period', $period)
            ->first();

        $declaration = $operator->revenueDeclarations()->where('period', $period)->first();
        $recorded = $revenue->recordedTotals($operator->id, $period);

        $exceptions = ReconciliationException::query()
            ->with(['parcel', 'reviewer'])
            ->where('operator_id', $operator->id)
            ->where('period', $period)
            ->orderByDesc('detected_at')
            ->paginate(20)
            ->withQueryString();

        $feeHistory = FeeAssessment::query()
            ->where('operator_id', $operator->id)
            ->orderByDesc('period')
            ->limit(12)
            ->get();

        $volumeVariance = $declaration !== null ? (int) $declaration->declared_parcels - $recorded['parcels'] : null;
        $revenueVariance = $declaration !== null ? round((float) $declaration->declared_revenue_mwk - $recorded['charges_mwk'], 2) : null;

        return view('macra.revenue.show', compact(
            'operator',
            'period',
            'periods',
            'assessment',
            'declaration',
            'recorded',
            'exceptions',
            'feeHistory',
            'volumeVariance',
            'revenueVariance',
        ));
    }

    public function reconcile(Request $request, Operator $operator, RevenueAssuranceService $revenue): RedirectResponse
    {
        $data = $request->validate(['period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $result = $revenue->reconcile($operator, $data['period'], $request->user());

        return redirect()
            ->route('macra.revenue.show', ['operator' => $operator, 'period' => $result['assessment']->period])
            ->with('status', sprintf(
                'Reconciliation complete. %d exception(s) raised, %d open for %s.',
                array_sum($result['exceptions']),
                $result['open_exceptions'],
                $result['assessment']->period,
            ));
    }

    public function reconcileAll(Request $request, RevenueAssuranceService $revenue): RedirectResponse
    {
        $data = $request->validate(['period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $period = $revenue->normalizePeriod($data['period']);

        $operators = 0;
        $raised = 0;
        foreach (Operator::query()->orderBy('name')->get() as $operator) {
            $result = $revenue->reconcile($operator, $period, $request->user());
            $operators++;
            $raised += array_sum($result['exceptions']);
        }

        return redirect()
            ->route('macra.revenue.index', ['period' => $period])
            ->with('status', sprintf('Reconciled %d operator(s) for %s. %d exception(s) raised or refreshed.', $operators, $period, $raised));
    }

    public function assess(Request $request, Operator $operator, RevenueAssuranceService $revenue): RedirectResponse
    {
        $data = $request->validate(['period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);
        $assessment = $revenue->assessFee($operator, $data['period'], $request->user());

        return redirect()
            ->route('macra.revenue.show', ['operator' => $operator, 'period' => $assessment->period])
            ->with('status', 'Fee assessed at MWK '.number_format((float) $assessment->assessed_mwk, 2).' for '.$assessment->period.'.');
    }

    public function payment(Request $request, FeeAssessment $feeAssessment, RevenueAssuranceService $revenue): RedirectResponse
    {
        $data = $request->validate([
            'amount_mwk' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'payment_reference' => ['nullable', 'string', 'max:80'],
        ]);

        $assessment = $revenue->recordPayment(
            $feeAssessment,
            (float) $data['amount_mwk'],
            $data['payment_reference'] ?? null,
            $request->user(),
        );

        return redirect()
            ->route('macra.revenue.show', ['operator' => $assessment->operator_id, 'period' => $assessment->period])
            ->with('status', 'Payment recorded. Outstanding balance is MWK '.number_format((float) $assessment->outstanding_mwk, 2).'.');
    }

    public function declaration(Request $request, Operator $operator, RevenueAssuranceService $revenue): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'declared_parcels' => ['required', 'integer', 'min:0', 'max:1000000'],
            'declared_revenue_mwk' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'channel' => ['nullable', 'string', 'max:30'],
        ]);

        $declaration = $revenue->declareRevenue(
            $operator,
            $data['period'],
            (int) $data['declared_parcels'],
            (float) $data['declared_revenue_mwk'],
            $data['channel'] ?? 'manual',
            $request->user(),
        );

        return redirect()
            ->route('macra.revenue.show', ['operator' => $operator, 'period' => $declaration->period])
            ->with('status', 'Declaration saved for '.$declaration->period.'. Run the reconciliation to raise exceptions.');
    }

    public function review(Request $request, ReconciliationException $exception, RevenueAssuranceService $revenue): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:open,under_review,resolved,accepted'],
            'review_note' => ['nullable', 'string', 'max:500'],
        ]);

        $revenue->reviewException($exception, $data['status'], $data['review_note'] ?? null, $request->user());

        return redirect()
            ->route('macra.revenue.show', ['operator' => $exception->operator_id, 'period' => $exception->period])
            ->with('status', 'Exception '.$exception->reference.' is now '.ReconciliationException::statusLabel($exception->status).'.');
    }

    public function waive(Request $request, FeeAssessment $feeAssessment): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:500']]);

        abort_unless($request->user()->hasPermission('fees.manage'), 403);

        $feeAssessment->forceFill([
            'payment_status' => 'waived',
            'outstanding_mwk' => 0,
            'notes' => $data['note'],
        ])->save();

        return redirect()
            ->route('macra.revenue.show', ['operator' => $feeAssessment->operator_id, 'period' => $feeAssessment->period])
            ->with('status', 'Assessment waived with a recorded reason. Date '.Carbon::now()->toDateString().'.');
    }
}
