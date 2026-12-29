<?php

namespace App\Http\Controllers\Operator;

use App\Enums\ParcelEventType;
use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Parcel;
use App\Services\ParcelEventService;
use App\Services\ParcelLabelService;
use App\Services\ParcelRegistrationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ParcelController extends Controller
{
    public function index(Request $request): View
    {
        $operatorId = (int) $request->user()->operator_id;

        $query = Parcel::query()
            ->where('operator_id', $operatorId)
            ->with(['originDistrict', 'destinationDistrict', 'lastEvent']);

        if (($q = trim((string) $request->query('q', ''))) !== '') {
            $query->where('tracking_no', 'like', '%'.strtoupper($q).'%');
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

        $parcels = $query->orderByDesc('registered_at')->paginate(15)->withQueryString();

        return view('operator.parcels.index', compact('parcels'));
    }

    public function show(Request $request, Parcel $parcel): View
    {
        $this->ensureOwned($request, $parcel);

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
            'events.district',
            'events.user',
            'events.agent.user',
            'alerts' => fn ($q) => $q->orderByDesc('last_detected_at'),
            'traces' => fn ($q) => $q->orderByDesc('opened_at'),
            'evaluations' => fn ($q) => $q->orderByDesc('evaluated_at')->limit(5),
            'assessments' => fn ($q) => $q->orderByDesc('evaluated_at')->limit(5),
            'notifications' => fn ($q) => $q->orderByDesc('id')->limit(10),
        ]);

        $eventTypes = array_values(array_filter(
            ParcelEventType::cases(),
            fn (ParcelEventType $type) => $type !== ParcelEventType::Registered,
        ));

        return view('operator.parcels.show', compact('parcel', 'eventTypes'));
    }

    public function label(Request $request, Parcel $parcel, ParcelLabelService $labels): View
    {
        $this->ensureOwned($request, $parcel);

        $label = $labels->label($parcel);
        $svg = $labels->svg($parcel);

        return view('operator.parcels.label', compact('parcel', 'label', 'svg'));
    }

    public function create(Request $request): View
    {
        $districts = District::query()->orderBy('name')->get();
        $serviceTypes = ['standard', 'express', 'freight', 'cross_border'];

        return view('operator.parcels.create', compact('districts', 'serviceTypes'));
    }

    public function store(Request $request, ParcelRegistrationService $registration): RedirectResponse
    {
        $operatorId = (int) $request->user()->operator_id;

        $data = $request->validate([
            'sender_name' => ['required', 'string', 'max:150'],
            'sender_phone' => ['required', 'string', 'max:40'],
            'sender_email' => ['nullable', 'email', 'max:150'],
            'receiver_name' => ['required', 'string', 'max:150'],
            'receiver_phone' => ['required', 'string', 'max:40'],
            'receiver_email' => ['nullable', 'email', 'max:150'],
            'origin_district_id' => ['required', 'integer', 'exists:districts,id'],
            'destination_district_id' => ['required', 'integer', 'exists:districts,id'],
            'service_type' => ['required', 'in:standard,express,freight,cross_border'],
            'weight_kg' => ['required', 'numeric', 'min:0.001', 'max:1000'],
            'declared_value_mwk' => ['nullable', 'numeric', 'min:0'],
            'applied_tariff_mwk' => ['nullable', 'numeric', 'min:0'],
        ]);

        $consents = [];
        foreach (['sender', 'receiver'] as $contact) {
            foreach (['sms', 'whatsapp', 'email'] as $channel) {
                $consents[$contact][$channel] = $request->boolean("consents.$contact.$channel");
            }
        }

        $data['operator_id'] = $operatorId;
        $data['branch_id'] = $request->user()->branch_id;

        try {
            $parcel = $registration->register($data, 'dashboard', $request->user(), null, null, null, $consents);
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['parcel' => $e->getMessage()]);
        }

        $message = 'Parcel registered as '.$parcel->tracking_no.'.';
        if ($parcel->tariff_mismatch) {
            $message .= ' Tariff mismatch flagged for review.';
        }

        return redirect()->route('operator.parcels.show', $parcel)->with('status', $message);
    }

    public function recordEvent(Request $request, Parcel $parcel, ParcelEventService $events): RedirectResponse
    {
        $this->ensureOwned($request, $parcel);

        $allowed = array_values(array_diff(ParcelEventType::values(), [ParcelEventType::Registered->value]));

        $data = $request->validate([
            'type' => ['required', 'in:'.implode(',', $allowed)],
            'occurred_at' => ['nullable', 'date'],
            'district_id' => ['nullable', 'integer', 'exists:districts,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $occurredAt = ! empty($data['occurred_at']) ? Carbon::parse($data['occurred_at']) : now();

        try {
            $events->record($parcel, $data['type'], $occurredAt, [
                'source' => 'dashboard',
                'actor_type' => 'user',
                'user_id' => $request->user()->id,
                'branch_id' => $parcel->branch_id ?? $request->user()->branch_id,
                'district_id' => $data['district_id'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);
        } catch (DomainException $e) {
            throw ValidationException::withMessages([
                'type' => $e->getMessage() === 'parcel_closed' ? 'This parcel is already closed and cannot receive new events.' : $e->getMessage(),
            ]);
        }

        return redirect()->route('operator.parcels.show', $parcel)->with('status', 'Event recorded.');
    }

    private function ensureOwned(Request $request, Parcel $parcel): void
    {
        abort_unless($parcel->operator_id === (int) $request->user()->operator_id, 404);
    }
}
