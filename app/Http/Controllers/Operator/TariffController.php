<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Route;
use App\Models\Tariff;
use App\Models\WeightBand;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TariffController extends Controller
{
    public function index(Request $request): View
    {
        $tariffs = Tariff::query()
            ->where('operator_id', $request->user()->operator_id)
            ->with(['route.originDistrict', 'route.destinationDistrict', 'weightBand'])
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->paginate(20);

        return view('operator.tariffs.index', compact('tariffs'));
    }

    public function create(Request $request): View
    {
        $operatorId = (int) $request->user()->operator_id;

        return view('operator.tariffs.create', [
            'bands' => WeightBand::query()->where(fn ($q) => $q->whereNull('operator_id')->orWhere('operator_id', $operatorId))->orderBy('sort')->get(),
            'routes' => Route::query()->where('operator_id', $operatorId)->where('active', true)->with(['originDistrict', 'destinationDistrict'])->orderBy('name')->get(),
            'serviceTypes' => ['standard', 'express', 'freight', 'cross_border'],
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $operatorId = (int) $request->user()->operator_id;

        $data = $request->validate([
            'route_id' => ['nullable', 'integer', 'exists:routes,id'],
            'service_type' => ['required', 'in:standard,express,freight,cross_border'],
            'weight_band_id' => ['required', 'integer', 'exists:weight_bands,id'],
            'amount_mwk' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'approval_ref' => ['nullable', 'string', 'max:80'],
        ]);

        if (! empty($data['route_id'])) {
            $route = Route::query()->find($data['route_id']);
            if ($route === null || $route->operator_id !== $operatorId) {
                throw ValidationException::withMessages(['route_id' => 'The selected route does not belong to your operator.']);
            }
        }

        $band = WeightBand::query()->find($data['weight_band_id']);
        if ($band === null || ($band->operator_id !== null && $band->operator_id !== $operatorId)) {
            throw ValidationException::withMessages(['weight_band_id' => 'The selected weight band is not available to your operator.']);
        }

        $tariff = Tariff::query()->create([
            'operator_id' => $operatorId,
            'route_id' => $data['route_id'] ?? null,
            'service_type' => $data['service_type'],
            'weight_band_id' => $data['weight_band_id'],
            'amount_mwk' => $data['amount_mwk'],
            'currency' => 'MWK',
            'effective_from' => $data['effective_from'],
            'effective_to' => $data['effective_to'] ?? null,
            'approval_ref' => $data['approval_ref'] ?? null,
            'approved_at' => now(),
            'status' => 'active',
            'created_by' => $request->user()->id,
        ]);

        $audit->log('tariff.created', $tariff, [
            'operator_id' => $operatorId,
            'service_type' => $tariff->service_type,
            'amount_mwk' => (float) $tariff->amount_mwk,
        ]);

        return redirect()->route('operator.tariffs.index')->with('status', 'Tariff recorded.');
    }
}
