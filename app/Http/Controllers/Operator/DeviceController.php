<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentDevice;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        $agents = Agent::query()
            ->where('operator_id', $request->user()->operator_id)
            ->with(['user', 'branch', 'devices' => fn ($q) => $q->orderByDesc('last_seen_at')])
            ->orderBy('id')
            ->get();

        return view('operator.devices.index', compact('agents'));
    }

    public function revoke(Request $request, AgentDevice $device, AuditLogger $audit): RedirectResponse
    {
        $device->loadMissing('agent');
        abort_unless($device->agent !== null && $device->agent->operator_id === (int) $request->user()->operator_id, 404);

        if (! $device->isRevoked()) {
            $device->update(['revoked_at' => now()]);
            $audit->log('device.revoked', $device, ['agent_id' => $device->agent_id, 'device_uuid' => $device->device_uuid]);
        }

        return redirect()->route('operator.devices.index')->with('status', 'Device access revoked.');
    }
}
