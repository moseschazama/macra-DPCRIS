@extends('layouts.app')

@section('title', 'Audit trail')
@section('heading', 'Audit trail')

@section('content')
@php $integrity = session('integrity_result'); @endphp
<div class="space-y-5">
    @if (is_array($integrity))
        <section class="rounded-2xl border {{ ! empty($integrity['ok']) ? 'border-emerald-200 bg-emerald-50' : 'border-rose-300 bg-rose-50' }} p-5">
            <h2 class="text-sm font-bold {{ ! empty($integrity['ok']) ? 'text-emerald-900' : 'text-rose-900' }}">
                Integrity check: {{ ! empty($integrity['ok']) ? 'PASSED — no tampering detected' : 'FAILED — tampering or corruption detected' }}
            </h2>
            <div class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                <div class="rounded-lg border border-white/60 bg-white/70 p-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Audit log hash chain</p>
                    <p class="mt-1 font-semibold {{ ! empty($integrity['audit']['ok']) ? 'text-emerald-700' : 'text-rose-700' }}">{{ ! empty($integrity['audit']['ok']) ? 'Valid' : 'Broken' }}</p>
                    <p class="mt-0.5 text-xs text-slate-600">{{ $integrity['audit']['checked'] ?? 0 }} entries checked @if (! empty($integrity['audit']['broken_at'])) · first broken at entry #{{ $integrity['audit']['broken_at'] }}@endif</p>
                </div>
                <div class="rounded-lg border border-white/60 bg-white/70 p-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Parcel event hash chains</p>
                    <p class="mt-1 font-semibold {{ ! empty($integrity['parcels']['ok']) ? 'text-emerald-700' : 'text-rose-700' }}">{{ ! empty($integrity['parcels']['ok']) ? 'Valid' : 'Broken' }}</p>
                    <p class="mt-0.5 text-xs text-slate-600">{{ $integrity['parcels']['checked_parcels'] ?? 0 }} parcel(s), {{ $integrity['parcels']['checked_events'] ?? 0 }} event(s) checked @if (! empty($integrity['parcels']['broken_parcels'])) · broken parcel ids: {{ implode(', ', $integrity['parcels']['broken_parcels']) }}@endif</p>
                </div>
            </div>
        </section>
    @endif

    <div class="flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('macra.audit.index') }}" class="flex flex-wrap items-end gap-2 text-sm">
            <label class="block"><span class="text-xs font-medium text-slate-600">Action prefix</span><input name="action" value="{{ request('action') }}" placeholder="e.g. parcel. or licence." class="mt-1 rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="block"><span class="text-xs font-medium text-slate-600">Actor type</span>
                <select name="actor_type" class="mt-1 rounded-lg border border-slate-300 px-2.5 py-2">
                    <option value="">Any actor</option>
                    @foreach (['user' => 'User', 'agent' => 'Agent', 'system' => 'System', 'guest' => 'Guest', 'api_client' => 'API client'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('actor_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
            <a href="{{ route('macra.audit.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </form>
        <form method="POST" action="{{ route('macra.audit.verify') }}">
            @csrf
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Verify hash chains now</button>
        </form>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">#</th>
                        <th class="px-4 py-3">When (UTC)</th>
                        <th class="px-4 py-3">Actor</th>
                        <th class="px-4 py-3">Action</th>
                        <th class="px-4 py-3">Entity</th>
                        <th class="px-4 py-3">Meta</th>
                        <th class="px-4 py-3">Hash</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr class="align-top hover:bg-slate-50">
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $log->id }}</td>
                            <td class="px-4 py-3 text-xs">{{ $log->occurred_at?->utc()->format('d M Y H:i:s') }}</td>
                            <td class="px-4 py-3 text-xs"><span class="font-medium text-slate-900">{{ $log->actor_label ?? '—' }}</span><span class="block text-slate-500">{{ $log->actor_type }}@if ($log->actor_id) #{{ $log->actor_id }}@endif</span></td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $log->action }}</td>
                            <td class="px-4 py-3 text-xs">{{ $log->entity_type ? class_basename($log->entity_type).'#'.$log->entity_id : '—' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">@if (! empty($log->meta))<code class="break-all text-[11px]">{{ \Illuminate\Support\Str::limit(json_encode($log->meta, JSON_UNESCAPED_SLASHES), 140) }}</code>@else — @endif</td>
                            <td class="px-4 py-3 font-mono text-[10px] text-slate-500" title="{{ $log->hash }}">{{ substr((string) $log->hash, 0, 12) }}…</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No audit entries match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($logs->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $logs->links() }}</div>
        @endif
    </div>
    <p class="text-xs text-slate-500">Each audit entry is linked to the previous one by a SHA-256 hash chain. The verifier recomputes every entry and every parcel event chain; any edit, deletion or reordering breaks the chain.</p>
</div>
@endsection
