<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ComplianceAlert;
use App\Models\Parcel;
use App\Models\ReconciliationException;
use App\Services\ReportExporter;
use App\Services\ReportingService;
use App\Services\RevenueAssuranceService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, ReportingService $reporting, RevenueAssuranceService $revenue, ReportExporter $exporter): View
    {
        $operator = $request->user()->operator;
        abort_if($operator === null, 403);

        $summary = $reporting->operatorSummary($operator);

        $byDestination = Parcel::query()
            ->where('operator_id', $operator->id)
            ->with('destinationDistrict')
            ->get()
            ->groupBy(fn (Parcel $parcel) => $parcel->destinationDistrict?->name ?? 'Unknown')
            ->map(fn ($group) => [
                'count' => $group->count(),
                'active' => $group->filter(fn (Parcel $parcel) => ! $parcel->isTerminal())->count(),
                'delayed' => $group->filter(fn (Parcel $parcel) => $parcel->service_state === 'delayed')->count(),
            ])
            ->sortByDesc('count')
            ->take(10);

        $topAlerts = ComplianceAlert::query()
            ->selectRaw('type, count(*) as total')
            ->where('operator_id', $operator->id)
            ->groupBy('type')
            ->orderByDesc('total')
            ->pluck('total', 'type');

        $period = $exporter->defaultPeriod($request->query('period'));
        $periods = $revenue->availablePeriods();
        if (! in_array($period, $periods, true)) {
            $periods = array_values(array_unique([...$periods, $period]));
        }
        $assessment = $operator->feeAssessments()->where('period', $period)->first();
        $declaration = $operator->revenueDeclarations()->where('period', $period)->first();
        $recorded = $revenue->recordedTotals($operator->id, $period);
        $exceptions = ReconciliationException::query()
            ->where('operator_id', $operator->id)
            ->where('period', $period)
            ->whereIn('status', ReconciliationException::OPEN_STATUSES)
            ->orderByDesc('detected_at')
            ->limit(10)
            ->get();

        return view('operator.reports.index', compact(
            'operator',
            'summary',
            'byDestination',
            'topAlerts',
            'period',
            'periods',
            'assessment',
            'declaration',
            'recorded',
            'exceptions',
        ));
    }

    public function export(Request $request, string $format, ReportExporter $exporter): Response
    {
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);

        $operator = $request->user()->operator;
        abort_if($operator === null, 403);

        $period = $exporter->defaultPeriod($request->query('period'));
        $body = $format === 'csv' ? $exporter->operatorCsv($operator, $period) : $exporter->operatorPdf($operator, $period);

        return response($body, 200, [
            'Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$exporter->operatorFilename($operator, $period, $format).'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
