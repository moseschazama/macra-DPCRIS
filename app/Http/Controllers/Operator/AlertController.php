<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\ComplianceAlert;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(Request $request): View
    {
        $operatorId = (int) $request->user()->operator_id;

        $query = ComplianceAlert::query()
            ->where('operator_id', $operatorId)
            ->with('parcel');

        if (($status = (string) $request->query('status', '')) !== '') {
            $query->where('status', $status);
        }
        if (($severity = (string) $request->query('severity', '')) !== '') {
            $query->where('severity', $severity);
        }

        $alerts = $query->orderByDesc('last_detected_at')->paginate(15)->withQueryString();

        return view('operator.alerts.index', compact('alerts'));
    }

    public function show(Request $request, ComplianceAlert $alert): View
    {
        abort_unless($alert->operator_id === (int) $request->user()->operator_id, 404);

        $alert->load([
            'parcel',
            'riskAssessment',
            'trace',
            'actions' => fn ($q) => $q->orderBy('id'),
            'actions.user',
        ]);

        return view('operator.alerts.show', compact('alert'));
    }
}
