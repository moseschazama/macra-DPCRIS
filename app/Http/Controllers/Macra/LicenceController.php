<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\OperatorLicence;
use App\Services\AuditLogger;
use App\Services\LicensingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LicenceController extends Controller
{
    public function index(LicensingService $licensing): View
    {
        $licences = OperatorLicence::query()
            ->with('operator')
            ->orderByDesc('last_synced_at')
            ->orderByDesc('id')
            ->paginate(20);

        $statuses = $licences->getCollection()->mapWithKeys(fn (OperatorLicence $licence) => [
            $licence->id => $licensing->statusAt($licence->operator_id),
        ]);

        return view('macra.licences.index', compact('licences', 'statuses'));
    }

    public function syncAll(LicensingService $licensing, AuditLogger $audit): RedirectResponse
    {
        $synced = $licensing->syncAll();

        $audit->log('licence.synced_all', null, ['count' => count($synced)]);

        return redirect()->route('macra.licences.index')->with('status', sprintf('%d licence record(s) refreshed from the simulated MACRA registry.', count($synced)));
    }
}
