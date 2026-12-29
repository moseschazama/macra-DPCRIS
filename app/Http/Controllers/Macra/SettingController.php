<?php

namespace App\Http\Controllers\Macra;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::query()->orderBy('group')->orderBy('key')->get();

        return view('macra.settings.index', [
            'settings' => $settings,
            'effective' => [
                'risk_version' => config('dpcris.risk.version'),
                'risk_weights' => config('dpcris.risk.weights'),
                'risk_bands' => config('dpcris.risk.bands'),
                'defaults' => config('dpcris.defaults'),
                'retention' => config('dpcris.retention'),
                'verification' => config('dpcris.verification'),
                'sync_max_events' => config('dpcris.sync.max_events_per_batch'),
                'import_max_rows' => config('dpcris.import.max_rows'),
            ],
        ]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9._-]+$/'],
            'value' => ['nullable', 'string', 'max:500'],
        ]);

        $value = isset($data['value']) && trim($data['value']) !== '' ? trim($data['value']) : null;

        Setting::setValue($data['key'], $value, 'general', $request->user()->id);

        $audit->log('setting.updated', null, ['key' => $data['key'], 'value' => $value]);

        return redirect()->route('macra.settings.index')->with('status', 'Setting "'.$data['key'].'" saved.');
    }
}
