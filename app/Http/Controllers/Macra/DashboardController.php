<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\ComplianceAlert;
use App\Services\ReportingService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(ReportingService $reporting): View
    {
        $overview = $reporting->macraOverview();
        $operatorSummaries = $overview['operators'];
        $recentAlerts = ComplianceAlert::query()
            ->with(['parcel', 'operator'])
            ->orderByDesc('last_detected_at')
            ->limit(8)
            ->get();
        $auditTrail = $reporting->recentAuditTrail(8);

        return view('macra.dashboard', compact('overview', 'operatorSummaries', 'recentAlerts', 'auditTrail'));
    }
}
