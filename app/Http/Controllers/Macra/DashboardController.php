<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplianceAlert;
use App\Models\District;
use App\Models\Parcel;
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

    public function intelligence(): View
    {
        $districts = District::query()->orderBy('region')->orderBy('name')->get()->map(function (District $district) {
            $originParcels = Parcel::query()->where('origin_district_id', $district->id);
            $destinationParcels = Parcel::query()->where('destination_district_id', $district->id);
            $active = (clone $destinationParcels)->whereNotIn('status', ['collected', 'cancelled', 'returned']);
            $delayed = (clone $active)->where('service_state', 'delayed')->count();
            $atRisk = (clone $active)->where('service_state', 'at_risk')->count();

            return [
                'district' => $district,
                'origin_parcels' => (clone $originParcels)->count(),
                'destination_parcels' => (clone $destinationParcels)->count(),
                'active_parcels' => (clone $active)->count(),
                'delayed_parcels' => $delayed,
                'at_risk_parcels' => $atRisk,
                'complaints' => Complaint::query()
                    ->whereHas('parcel', fn ($q) => $q->where('origin_district_id', $district->id)->orWhere('destination_district_id', $district->id))
                    ->count(),
            ];
        });

        return view('macra.intelligence', ['districts' => $districts]);
    }
}
