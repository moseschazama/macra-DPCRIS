<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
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
        $period = $exporter->defaultPeriod($request->query('period'));
        $periods = $revenue->availablePeriods();
        if (! in_array($period, $periods, true)) {
            $periods = array_values(array_unique([...$periods, $period]));
        }

        $overview = $reporting->macraOverview();
        $operatorSummaries = $overview['operators'];
        $auditTrail = $reporting->recentAuditTrail(15);
        $feeOverview = $revenue->overview($period);

        return view('macra.reports.index', compact('overview', 'operatorSummaries', 'auditTrail', 'feeOverview', 'period', 'periods'));
    }

    public function export(Request $request, string $format, ReportExporter $exporter): Response
    {
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);

        $period = $exporter->defaultPeriod($request->query('period'));
        $body = $format === 'csv' ? $exporter->macraCsv($period) : $exporter->macraPdf($period);

        return response($body, 200, [
            'Content-Type' => $format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$exporter->macraFilename($period, $format).'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
