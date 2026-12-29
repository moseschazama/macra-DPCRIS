<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Services\ReportingService;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(ReportingService $reporting): View
    {
        $overview = $reporting->macraOverview();
        $operatorSummaries = $overview['operators'];
        $auditTrail = $reporting->recentAuditTrail(15);

        return view('macra.reports.index', compact('overview', 'operatorSummaries', 'auditTrail'));
    }
}
