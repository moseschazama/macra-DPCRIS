<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\Operator;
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
        $query = Tariff::query()->with(['operator', 'route.originDistrict', 'route.destinationDistrict', 'weightBand']);

        if (($operatorId = $request->query('operator_id')) !== null && $operatorId !== '') {
            $query->where('operator_id', (int) $operatorId);
        }

        $tariffs = $query->orderByDesc('effective_from')->orderByDesc('id')->paginate(20)->withQueryString();
        $operators = Operator::query()->orderBy('name')->get();

        return view('macra.tariffs.index', compact('tariffs', 'operators'));
    }

    public function create(): View
    {
        return view('macra.tariffs.create', [
            'operators' => Operator::query()->orderBy('name')->get(),
            'bands' => WeightBand::query()->orderBy('sort')->get(),
            'routes' => Route::query()->with(['operator', 'originDistrict', 'destinationDistrict'])->orderBy('operator_id')->get(),
            'serviceTypes' => ['standard', 'express', 'freight', 'cross_border'],
        ]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'operator_id' => ['required', 'integer', 'exists:operators,id'],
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
            if ($route === null || $route->operator_id !== (int) $data['operator_id']) {
                throw ValidationException::withMessages(['route_id' => 'The selected route does not belong to the selected operator.']);
            }
        }

        $band = WeightBand::query()->find($data['weight_band_id']);
        if ($band === null || ($band->operator_id !== null && $band->operator_id !== (int) $data['operator_id'])) {
            throw ValidationException::withMessages(['weight_band_id' => 'The selected weight band is not available to the selected operator.']);
        }

        $tariff = Tariff::query()->create([
            'operator_id' => $data['operator_id'],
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
            'operator_id' => $tariff->operator_id,
            'service_type' => $tariff->service_type,
            'amount_mwk' => (float) $tariff->amount_mwk,
        ]);

        return redirect()->route('macra.tariffs.index')->with('status', 'Approved tariff recorded.');
    }
}
