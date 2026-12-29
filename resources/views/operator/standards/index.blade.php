@extends('layouts.app')

@section('title', 'Service standards')
@section('heading', 'Service standards')

@section('content')
<div class="space-y-5">
    <p class="text-sm text-slate-600">These are the delivery commitments that apply to your parcels. National defaults are set by MACRA; operator-specific standards override them for matching routes and service types.</p>

    <div class="space-y-4">
        @forelse ($standards as $item)
            @php $standard = $item['standard']; $params = $item['params']; @endphp
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{{ $standard->label() }}</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $item['scope'] }} · {{ ucfirst(str_replace('_', ' ', $standard->service_type ?? 'all services')) }}
                            @if ($standard->route) · route {{ $standard->route->name }} @endif
                            · effective {{ $standard->effective_from?->toDateString() ?? '—' }} → {{ $standard->effective_to?->toDateString() ?? 'open' }}
                        </p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $standard->operator_id === null ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $item['scope'] }}</span>
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-3 lg:grid-cols-6">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Commitment</dt><dd class="mt-0.5 font-semibold">{{ $params['commitment_hours'] ?? $standard->commitment_hours }} h</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Basis</dt><dd class="mt-0.5 font-semibold">{{ ucfirst(str_replace('_', ' ', $params['basis'] ?? $standard->basis)) }}</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">At-risk ratio</dt><dd class="mt-0.5 font-semibold">{{ $params['at_risk_ratio'] ?? $standard->at_risk_ratio }}</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Stale after</dt><dd class="mt-0.5 font-semibold">{{ $params['stale_after_hours'] ?? $standard->stale_after_hours }} h</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Auto-trace</dt><dd class="mt-0.5 font-semibold">{{ $params['auto_trace_after_hours'] ?? $standard->auto_trace_after_hours }} h</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Escalate</dt><dd class="mt-0.5 font-semibold">{{ $params['escalate_after_hours'] ?? $standard->escalate_after_hours }} h</dd></div>
                </dl>
            </section>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No service standards are configured yet.</div>
        @endforelse
    </div>
</div>
@endsection
