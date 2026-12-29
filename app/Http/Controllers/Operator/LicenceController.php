<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\OperatorLicence;
use App\Services\LicensingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LicenceController extends Controller
{
    public function index(Request $request, LicensingService $licensing): View
    {
        $operator = $request->user()->operator;
        abort_if($operator === null, 403);

        $licences = OperatorLicence::query()
            ->where('operator_id', $operator->id)
            ->orderByDesc('last_synced_at')
            ->orderByDesc('id')
            ->get();

        return view('operator.licence.index', [
            'operator' => $operator,
            'licences' => $licences,
            'status' => $licensing->statusAt($operator),
        ]);
    }
}
