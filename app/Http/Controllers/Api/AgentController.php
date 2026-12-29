<?php

namespace App\Http\Controllers\Api;

use App\Enums\ParcelEventType;
use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentDevice;
use App\Models\District;
use App\Models\Parcel;
use App\Services\ParcelLabelService;
use App\Services\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgentController extends Controller
{
    public function bootstrap(Request $request): JsonResponse
    {
        $agent = $this->agent($request);

        return response()->json([
            'agent' => [
                'id' => $agent->id,
                'employee_no' => $agent->employee_no,
                'operator' => $agent->operator?->only(['id', 'name', 'short_code']),
                'branch' => $agent->branch?->only(['id', 'name', 'code']),
            ],
            'districts' => District::query()->orderBy('name')->get(['id', 'name', 'region']),
            'event_types' => array_values(array_diff(ParcelEventType::values(), [ParcelEventType::Registered->value])),
            'service_types' => ['standard', 'express', 'freight', 'cross_border'],
            'parcels' => $this->parcelsPayload($agent),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function parcels(Request $request): JsonResponse
    {
        $agent = $this->agent($request);

        return response()->json([
            'parcels' => $this->parcelsPayload($agent),
            'server_time' => now()->toIso8601String(),
        ]);
    }

    public function label(Request $request, string $trackingNo, ParcelLabelService $labels): JsonResponse
    {
        $agent = $this->agent($request);

        $parcel = Parcel::query()
            ->where('operator_id', $agent->operator_id)
            ->where('tracking_no', strtoupper(trim($trackingNo)))
            ->first();

        abort_if($parcel === null, 404, 'This parcel is not on your operator account.');

        $label = $labels->label($parcel);

        return response()->json([
            'label' => [
                'tracking_no' => $label['tracking_no'],
                'operator' => $label['operator'],
                'route' => $label['route'],
                'service_type' => $label['service_type'],
                'weight_kg' => $label['weight_kg'],
                'charge_mwk' => $label['charge_mwk'],
                'registered_at' => $label['registered_at'],
                'payload' => $label['payload'],
                'matrix' => $label['matrix'],
                'web_label_url' => route('operator.parcels.label', $parcel),
            ],
        ]);
    }

    public function sync(Request $request, SyncService $sync): JsonResponse
    {
        $agent = $this->agent($request);
        $payload = $request->all();

        $result = $sync->sync($agent, $payload, $request->ip());

        if (is_string($payload['device_uuid'] ?? null) && $payload['device_uuid'] !== '') {
            AgentDevice::query()
                ->where('agent_id', $agent->id)
                ->where('device_uuid', $payload['device_uuid'])
                ->update(['last_seen_at' => now()]);
        }

        $status = isset($result['error']) ? 422 : 200;

        return response()->json($result, $status);
    }

    private function agent(Request $request): Agent
    {
        $user = $request->user();

        abort_unless($user !== null && $user->tokenCan('agent'), 403, 'This endpoint requires an agent token.');
        abort_unless($user->status === 'active', 403, 'Account is not active.');

        $agent = $user->agent()->with(['operator', 'branch'])->first();
        abort_if($agent === null, 403, 'No field agent profile is linked to this account.');
        abort_unless($agent->status === 'active', 403, 'Field agent profile is not active.');

        return $agent;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function parcelsPayload(Agent $agent): array
    {
        return Parcel::query()
            ->where('operator_id', $agent->operator_id)
            ->where(function ($query) use ($agent) {
                $query->where('registered_by_agent_id', $agent->id)->orWhere('created_by_user_id', $agent->user_id);
            })
            ->with(['originDistrict', 'destinationDistrict', 'lastEvent', 'events'])
            ->orderByDesc('registered_at')
            ->limit(40)
            ->get()
            ->map(fn (Parcel $parcel) => [
                'id' => $parcel->id,
                'tracking_no' => $parcel->tracking_no,
                'public_id' => $parcel->public_id,
                'client_parcel_uuid' => $parcel->client_parcel_uuid,
                'status' => $parcel->status,
                'status_label' => $parcel->statusEnum()->label(),
                'service_state' => $parcel->service_state,
                'service_type' => $parcel->service_type,
                'origin' => $parcel->originDistrict?->name,
                'destination' => $parcel->destinationDistrict?->name,
                'weight_kg' => (float) $parcel->weight_kg,
                'applied_tariff_mwk' => (float) $parcel->applied_tariff_mwk,
                'expected_tariff_mwk' => $parcel->expected_tariff_mwk !== null ? (float) $parcel->expected_tariff_mwk : null,
                'tariff_mismatch' => (bool) $parcel->tariff_mismatch,
                'risk_band' => $parcel->risk_band,
                'registered_at' => $parcel->registered_at?->toIso8601String(),
                'events' => $parcel->events->map(fn ($event) => [
                    'id' => $event->id,
                    'type' => $event->type,
                    'sequence' => $event->sequence,
                    'occurred_at' => $event->occurred_at?->toIso8601String(),
                    'notes' => $event->notes,
                ])->values(),
            ])
            ->all();
    }
}
