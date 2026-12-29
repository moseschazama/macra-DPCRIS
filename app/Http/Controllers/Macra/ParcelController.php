<?php

namespace App\Http\Controllers\Macra;

use App\Enums\ParcelEventType;
use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Models\Parcel;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParcelController extends Controller
{
    public function index(Request $request): View
    {
        $query = Parcel::query()->with(['operator', 'originDistrict', 'destinationDistrict', 'lastEvent']);

        if (($q = trim((string) $request->query('q', ''))) !== '') {
            $query->where('tracking_no', 'like', '%'.strtoupper($q).'%');
        }
        if (($operatorId = $request->query('operator_id')) !== null && $operatorId !== '') {
            $query->where('operator_id', (int) $operatorId);
        }
        if (($status = (string) $request->query('status', '')) !== '') {
            $query->where('status', $status);
        }
        if (($state = (string) $request->query('service_state', '')) !== '') {
            $query->where('service_state', $state);
        }
        if ($request->query('mismatch') === '1') {
            $query->where('tariff_mismatch', true);
        }

        $parcels = $query->orderByDesc('registered_at')->paginate(20)->withQueryString();
        $operators = Operator::query()->orderBy('name')->get();

        return view('macra.parcels.index', compact('parcels', 'operators'));
    }

    public function show(Request $request, Parcel $parcel, AuditLogger $audit): View
    {
        $parcel->load([
            'operator',
            'branch',
            'originDistrict',
            'destinationDistrict',
            'route',
            'weightBand',
            'tariff',
            'serviceStandard',
            'licenceSnapshot',
            'revenueRecord',
            'lastEvent',
            'createdByUser',
            'registeredByAgent.user',
            'events.district',
            'events.user',
            'alerts' => fn ($q) => $q->orderByDesc('last_detected_at'),
            'traces' => fn ($q) => $q->orderByDesc('opened_at'),
            'evaluations' => fn ($q) => $q->orderByDesc('evaluated_at')->limit(5),
            'assessments' => fn ($q) => $q->orderByDesc('evaluated_at')->limit(5),
            'notifications' => fn ($q) => $q->orderByDesc('id')->limit(10),
            'complaints',
        ]);

        $audit->log('macra.parcel_viewed', $parcel, [
            'tracking_no' => $parcel->tracking_no,
            'operator_id' => $parcel->operator_id,
        ]);

        $eventTypes = array_values(array_filter(
            ParcelEventType::cases(),
            fn (ParcelEventType $type) => $type !== ParcelEventType::Registered,
        ));

        $openTrace = $parcel->traces->first(fn ($trace) => $trace->isOpen());

        return view('macra.parcels.show', compact('parcel', 'eventTypes', 'openTrace'));
    }
}
