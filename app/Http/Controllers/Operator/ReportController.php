<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ComplianceAlert;
use App\Models\Parcel;
use App\Services\ReportingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, ReportingService $reporting): View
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

        return view('operator.reports.index', compact('operator', 'summary', 'byDestination', 'topAlerts'));
    }
}
