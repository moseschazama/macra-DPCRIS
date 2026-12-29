<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Models\Route;
use App\Models\ServiceStandard;
use App\Services\AuditLogger;
use App\Services\ServiceStandardResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StandardController extends Controller
{
    public function index(ServiceStandardResolver $resolver): View
    {
        $standards = ServiceStandard::query()
            ->with(['operator', 'route'])
            ->orderByDesc('active')
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get()
            ->map(fn (ServiceStandard $standard) => [
                'standard' => $standard,
                'params' => $resolver->effectiveParameters($standard),
            ]);

        return view('macra.standards.index', compact('standards'));
    }

    public function create(): View
    {
        return view('macra.standards.create', [
            'operators' => Operator::query()->orderBy('name')->get(),
            'routes' => Route::query()->with(['operator', 'originDistrict', 'destinationDistrict'])->orderBy('operator_id')->get(),
            'serviceTypes' => ['standard', 'express', 'freight', 'cross_border'],
            'bases' => ['registered_at', 'first_scan'],
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'operator_id' => ['nullable', 'integer', 'exists:operators,id'],
            'route_id' => ['nullable', 'integer', 'exists:routes,id'],
            'service_type' => ['nullable', 'in:standard,express,freight,cross_border'],
            'commitment_hours' => ['required', 'integer', 'min:1', 'max:2160'],
            'basis' => ['required', 'in:registered_at,first_scan'],
            'at_risk_ratio' => ['required', 'numeric', 'min:0.1', 'max:0.99'],
            'stale_after_hours' => ['nullable', 'integer', 'min:1', 'max:2160'],
            'auto_trace_after_hours' => ['nullable', 'integer', 'min:1', 'max:2160'],
            'escalate_after_hours' => ['nullable', 'integer', 'min:1', 'max:2160'],
            'severe_ratio' => ['nullable', 'numeric', 'min:1', 'max:5'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'active' => ['nullable', 'boolean'],
        ]);

        $standard = ServiceStandard::query()->create([
            'operator_id' => $data['operator_id'] ?? null,
            'route_id' => $data['route_id'] ?? null,
            'service_type' => $data['service_type'] ?? null,
            'commitment_hours' => $data['commitment_hours'],
            'basis' => $data['basis'],
            'at_risk_ratio' => $data['at_risk_ratio'],
            'stale_after_hours' => $data['stale_after_hours'] ?? null,
            'auto_trace_after_hours' => $data['auto_trace_after_hours'] ?? null,
            'escalate_after_hours' => $data['escalate_after_hours'] ?? null,
            'severe_ratio' => $data['severe_ratio'] ?? null,
            'effective_from' => $data['effective_from'],
            'effective_to' => $data['effective_to'] ?? null,
            'active' => $request->boolean('active', true),
            'created_by' => $request->user()->id,
        ]);

        $audit->log('standard.created', $standard, [
            'operator_id' => $standard->operator_id,
            'service_type' => $standard->service_type,
            'commitment_hours' => $standard->commitment_hours,
            'basis' => $standard->basis,
        ]);

        return redirect()->route('macra.standards.index')->with('status', 'Service standard saved.');
    }
}
