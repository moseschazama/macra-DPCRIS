<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ServiceStandard;
use App\Services\ServiceStandardResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StandardController extends Controller
{
    public function index(Request $request, ServiceStandardResolver $resolver): View
    {
        $operatorId = (int) $request->user()->operator_id;

        $standards = ServiceStandard::query()
            ->where(fn ($q) => $q->whereNull('operator_id')->orWhere('operator_id', $operatorId))
            ->where('active', true)
            ->with(['route', 'operator'])
            ->orderByRaw('CASE WHEN operator_id IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('effective_from')
            ->get()
            ->map(fn (ServiceStandard $standard) => [
                'standard' => $standard,
                'params' => $resolver->effectiveParameters($standard),
                'scope' => $standard->operator_id === null ? 'National default' : 'Operator specific',
            ]);

        return view('operator.standards.index', compact('standards'));
    }
}
