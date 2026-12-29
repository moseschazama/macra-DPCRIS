<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use App\Models\OperatorLicence;
use App\Services\AuditLogger;
use App\Services\LicensingService;
use App\Services\ReportingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperatorController extends Controller
{
    public function index(Request $request, LicensingService $licensing): View
    {
        $operators = Operator::query()->withCount('parcels')->orderBy('name')->get()->map(function (Operator $operator) use ($licensing) {
            return [
                'operator' => $operator,
                'status' => $licensing->statusAt($operator),
                'licence' => $operator->latestLicence(),
            ];
        });

        return view('macra.operators.index', compact('operators'));
    }

    public function show(Operator $operator, ReportingService $reporting, LicensingService $licensing): View
    {
        $summary = $reporting->operatorSummary($operator);
        $licences = OperatorLicence::query()
            ->where('operator_id', $operator->id)
            ->orderByDesc('last_synced_at')
            ->orderByDesc('id')
            ->get();
        $licenceStatus = $licensing->statusAt($operator);
        $users = $operator->users()->with('roles')->orderBy('name')->get();
        $agents = $operator->agents()->with(['user', 'branch'])->orderBy('id')->get();

        return view('macra.operators.show', compact('operator', 'summary', 'licences', 'licenceStatus', 'users', 'agents'));
    }

    public function syncLicence(Operator $operator, LicensingService $licensing, AuditLogger $audit): RedirectResponse
    {
        $licence = $licensing->syncOperator($operator);

        $audit->log('licence.synced', $licence, [
            'operator_id' => $operator->id,
            'licence_no' => $licence->licence_no,
            'status' => $licence->status,
        ]);

        return redirect()->route('macra.operators.show', $operator)->with('status', 'Licence record refreshed from the simulated MACRA registry.');
    }
}
