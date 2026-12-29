<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\ComplianceAlert;
use App\Models\Operator;
use App\Services\AlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(Request $request): View
    {
        $query = ComplianceAlert::query()->with(['operator', 'parcel']);

        if (($status = (string) $request->query('status', '')) !== '') {
            $query->where('status', $status);
        }
        if (($severity = (string) $request->query('severity', '')) !== '') {
            $query->where('severity', $severity);
        }
        if (($type = (string) $request->query('type', '')) !== '') {
            $query->where('type', $type);
        }
        if (($operatorId = $request->query('operator_id')) !== null && $operatorId !== '') {
            $query->where('operator_id', (int) $operatorId);
        }

        $alerts = $query->orderByDesc('last_detected_at')->paginate(15)->withQueryString();
        $operators = Operator::query()->orderBy('name')->get();

        return view('macra.alerts.index', compact('alerts', 'operators'));
    }

    public function show(ComplianceAlert $alert): View
    {
        $alert->load([
            'operator',
            'parcel',
            'riskAssessment',
            'trace',
            'actions' => fn ($q) => $q->orderBy('id'),
            'actions.user',
            'acknowledger',
            'resolver',
            'overrider',
        ]);

        return view('macra.alerts.show', compact('alert'));
    }

    public function acknowledge(Request $request, ComplianceAlert $alert, AlertService $alerts): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $this->ensureActive($alert);

        $alerts->acknowledge($alert, $request->user(), $data['note'] ?? null);

        return redirect()->route('macra.alerts.show', $alert)->with('status', 'Alert acknowledged.');
    }

    public function resolve(Request $request, ComplianceAlert $alert, AlertService $alerts): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);
        $this->ensureActive($alert);

        $alerts->resolve($alert, $request->user(), $data['note']);

        return redirect()->route('macra.alerts.show', $alert)->with('status', 'Alert resolved.');
    }

    public function override(Request $request, ComplianceAlert $alert, AlertService $alerts): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $this->ensureActive($alert);

        $alerts->override($alert, $request->user(), $data['reason']);

        return redirect()->route('macra.alerts.show', $alert)->with('status', 'Alert overridden with reason recorded.');
    }

    private function ensureActive(ComplianceAlert $alert): void
    {
        if (! $alert->statusEnum()->isActive()) {
            throw ValidationException::withMessages([
                'status' => 'This alert is no longer active (current status: '.$alert->statusEnum()->label().').',
            ]);
        }
    }
}
