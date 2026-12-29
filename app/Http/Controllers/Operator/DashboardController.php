<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ComplianceAlert;
use App\Models\Parcel;
use App\Models\ParcelTrace;
use App\Services\ReportingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ReportingService $reporting): View
    {
        $operator = $request->user()->operator;
        abort_if($operator === null, 403, 'No operator is assigned to your account.');

        $summary = $reporting->operatorSummary($operator);

        $recentAlerts = ComplianceAlert::query()
            ->where('operator_id', $operator->id)
            ->with('parcel')
            ->orderByDesc('last_detected_at')
            ->limit(6)
            ->get();

        $activeParcels = Parcel::query()
            ->where('operator_id', $operator->id)
            ->active()
            ->with(['originDistrict', 'destinationDistrict', 'lastEvent'])
            ->orderByDesc('registered_at')
            ->limit(8)
            ->get();

        $openTraces = ParcelTrace::query()
            ->where('operator_id', $operator->id)
            ->whereNotIn('status', ['closed', 'cancelled'])
            ->with('parcel')
            ->orderBy('due_at')
            ->limit(5)
            ->get();

        return view('operator.dashboard', compact('operator', 'summary', 'recentAlerts', 'activeParcels', 'openTraces'));
    }
}
