<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Models\Parcel;
use App\Models\ParcelTrace;
use App\Services\TraceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TraceController extends Controller
{
    public function index(Request $request): View
    {
        $query = ParcelTrace::query()->with(['operator', 'parcel', 'alert']);

        if (($status = (string) $request->query('status', '')) !== '') {
            $query->where('status', $status);
        }
        if (($operatorId = $request->query('operator_id')) !== null && $operatorId !== '') {
            $query->where('operator_id', (int) $operatorId);
        }

        $traces = $query->orderByDesc('opened_at')->paginate(15)->withQueryString();
        $operators = Operator::query()->orderBy('name')->get();

        return view('macra.traces.index', compact('traces', 'operators'));
    }

    public function open(Request $request, Parcel $parcel, TraceService $traces): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'due_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
        ]);

        $existing = $traces->openTraceFor($parcel);
        if ($existing !== null) {
            throw ValidationException::withMessages([
                'reason' => 'This parcel already has an open trace ('.$existing->reference.').',
            ]);
        }

        $trace = $traces->openManualTrace(
            $parcel,
            $request->user(),
            $data['reason'],
            isset($data['due_hours']) ? (int) $data['due_hours'] : null,
        );

        return redirect()->route('macra.parcels.show', $parcel)->with('status', 'Trace '.$trace->reference.' opened.');
    }

    public function close(Request $request, ParcelTrace $trace, TraceService $traces): RedirectResponse
    {
        $data = $request->validate([
            'outcome' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        if (! $trace->isOpen()) {
            throw ValidationException::withMessages(['outcome' => 'This trace is already closed.']);
        }

        $traces->close($trace, $request->user(), $data['outcome'], $data['note'] ?? null);

        return redirect()->route('macra.traces.index')->with('status', 'Trace '.$trace->reference.' closed.');
    }
}
