<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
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
        $operatorId = (int) $request->user()->operator_id;

        $query = ParcelTrace::query()
            ->where('operator_id', $operatorId)
            ->with(['parcel', 'alert']);

        if (($status = (string) $request->query('status', '')) !== '') {
            $query->where('status', $status);
        }

        $traces = $query->orderByDesc('opened_at')->paginate(15)->withQueryString();

        return view('operator.traces.index', compact('traces'));
    }

    public function respond(Request $request, ParcelTrace $trace, TraceService $traces): RedirectResponse
    {
        abort_unless($trace->operator_id === (int) $request->user()->operator_id, 404);

        $data = $request->validate([
            'response' => ['required', 'string', 'max:2000'],
        ]);

        if (! $trace->isOpen()) {
            throw ValidationException::withMessages(['response' => 'This trace is already closed.']);
        }

        $traces->respond($trace, $request->user(), $data['response']);

        return redirect()->route('operator.traces.index')->with('status', 'Response recorded on trace '.$trace->reference.'.');
    }
}
