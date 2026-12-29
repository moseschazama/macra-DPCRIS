@extends('layouts.app')

@section('title', 'Service standards')
@section('heading', 'Service standards')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">National and operator-specific delivery commitments. The most specific active standard (operator → route → service type) wins at registration and evaluation time.</p>
        @if (auth()->user()->hasPermission('standards.manage'))
            <a href="{{ route('macra.standards.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add standard</a>
        @endif
    </div>

    <div class="space-y-4">
        @forelse ($standards as $item)
            @php $standard = $item['standard']; $params = $item['params']; @endphp
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{{ $standard->label() }}</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $standard->operator?->name ?? 'National default' }}
                            @if ($standard->route) · route {{ $standard->route->name ?: '#'.$standard->route->id }} ({{ $standard->route->originDistrict?->name }} → {{ $standard->route->destinationDistrict?->name }})@endif
                            · {{ ucfirst(str_replace('_', ' ', $standard->service_type ?? 'all services')) }}
                            · effective {{ $standard->effective_from?->toDateString() ?? '—' }} → {{ $standard->effective_to?->toDateString() ?? 'open' }}
                        </p>
                    </div>
                    <div class="flex gap-1.5">
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $standard->operator_id === null ? 'bg-indigo-100 text-indigo-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $standard->operator_id === null ? 'National' : 'Operator' }}</span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $standard->active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $standard->active ? 'Active' : 'Inactive' }}</span>
                    </div>
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4 lg:grid-cols-7">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Commitment</dt><dd class="mt-0.5 font-semibold">{{ $params['commitment_hours'] }} h</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Basis</dt><dd class="mt-0.5 font-semibold">{{ ucfirst(str_replace('_', ' ', $params['basis'])) }}</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">At-risk ratio</dt><dd class="mt-0.5 font-semibold">{{ $params['at_risk_ratio'] }}</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Stale after</dt><dd class="mt-0.5 font-semibold">{{ $params['stale_after_hours'] }} h</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Auto-trace</dt><dd class="mt-0.5 font-semibold">{{ $params['auto_trace_after_hours'] }} h</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Escalate</dt><dd class="mt-0.5 font-semibold">{{ $params['escalate_after_hours'] }} h</dd></div>
                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5"><dt class="text-[11px] uppercase tracking-wider text-slate-500">Severe ratio</dt><dd class="mt-0.5 font-semibold">{{ $params['severe_ratio'] }}×</dd></div>
                </dl>
            </section>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No service standards are configured yet. Add a national default to get started.</div>
        @endforelse
    </div>
</div>
@endsection
