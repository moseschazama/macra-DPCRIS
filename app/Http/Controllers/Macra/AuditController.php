<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\IntegrityVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query();

        if (($action = trim((string) $request->query('action', ''))) !== '') {
            $query->where('action', 'like', $action.'%');
        }
        if (($actorType = (string) $request->query('actor_type', '')) !== '') {
            $query->where('actor_type', $actorType);
        }

        $logs = $query->orderByDesc('id')->paginate(25)->withQueryString();

        return view('macra.audit.index', compact('logs'));
    }

    public function verify(IntegrityVerifier $verifier): RedirectResponse
    {
        $result = $verifier->all();

        return redirect()->route('macra.audit.index')->with('integrity_result', $result);
    }
}
