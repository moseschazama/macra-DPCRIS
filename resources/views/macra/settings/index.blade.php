@extends('layouts.app')

@section('title', 'Settings')
@section('heading', 'Platform settings')

@section('content')
<div class="grid gap-6 xl:grid-cols-2">
    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Set a setting</h2>
            <p class="mt-1 text-xs text-slate-500">Settings are key/value pairs stored in the database (for example the tracking number sequence). Every change is written to the audit trail.</p>
            <form method="POST" action="{{ route('macra.settings.update') }}" class="mt-4 grid gap-3 sm:grid-cols-[1fr_1.5fr_auto]">
                @csrf
                <label class="block text-sm"><span class="font-medium text-slate-700">Key</span>
                    <input name="key" value="{{ old('key') }}" required maxlength="80" pattern="[a-z0-9._-]+" placeholder="e.g. tracking.last_number" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </label>
                <label class="block text-sm"><span class="font-medium text-slate-700">Value</span>
                    <input name="value" value="{{ old('value') }}" maxlength="500" placeholder="Leave blank to clear" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </label>
                <div class="flex items-end">
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Save</button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4"><h3 class="text-sm font-semibold text-slate-900">Stored settings</h3></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr><th class="px-4 py-2.5">Key</th><th class="px-4 py-2.5">Value</th><th class="px-4 py-2.5">Group</th><th class="px-4 py-2.5">Updated</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($settings as $setting)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-xs">{{ $setting->key }}</td>
                                <td class="px-4 py-2.5 text-xs">{{ is_array($setting->value) ? ($setting->value['value'] ?? '—') : ($setting->value ?? '—') }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ $setting->group }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ $setting->updated_at?->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No settings stored yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-900">Effective configuration (read-only)</h2>
        <p class="mt-1 text-xs text-slate-500">These values come from <code class="rounded bg-slate-100 px-1 py-0.5">config/dpcris.php</code> and the environment. Change them through configuration management, not through this screen.</p>
        <dl class="mt-4 space-y-3 text-sm">
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Risk engine</dt>
                <dd class="mt-1">Rule version <span class="font-mono font-semibold">{{ $effective['risk_version'] }}</span> · weights <span class="font-mono text-xs">{{ json_encode($effective['risk_weights']) }}</span> · bands <span class="font-mono text-xs">{{ json_encode($effective['risk_bands']) }}</span></dd>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Default service standard parameters</dt>
                <dd class="mt-1 font-mono text-xs">{{ json_encode($effective['defaults']) }}</dd>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Retention</dt>
                <dd class="mt-1 font-mono text-xs">{{ json_encode($effective['retention']) }}</dd>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Verification</dt>
                <dd class="mt-1 font-mono text-xs">{{ json_encode($effective['verification']) }}</dd>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Limits</dt>
                <dd class="mt-1">Sync batch maximum: <strong>{{ $effective['sync_max_events'] }}</strong> events · CSV import maximum: <strong>{{ $effective['import_max_rows'] }}</strong> rows</dd>
            </div>
        </dl>
    </section>
</div>
@endsection
