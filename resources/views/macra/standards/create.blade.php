@extends('layouts.app')

@section('title', 'Add service standard')
@section('heading', 'Add a service standard')

@section('content')
@php
    $defaults = config('dpcris.defaults');
@endphp
<form method="POST" action="{{ route('macra.standards.store') }}" class="max-w-4xl space-y-6">
    @csrf
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Scope</h2>
        <p class="mt-1 text-xs text-slate-500">Leave the operator, route or service type blank to make the standard broader. The most specific active standard wins.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm"><span class="font-medium text-slate-700">Operator <span class="text-slate-400">(blank = national default)</span></span>
                <select name="operator_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">National default (all operators)</option>
                    @foreach ($operators as $operator)
                        <option value="{{ $operator->id }}" @selected((int) old('operator_id') === $operator->id)>{{ $operator->name }} ({{ $operator->short_code }})</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Route <span class="text-slate-400">(optional)</span></span>
                <select name="route_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All routes</option>
                    @foreach ($routes as $route)
                        <option value="{{ $route->id }}" @selected((int) old('route_id') === $route->id)>{{ $route->operator?->short_code }} · {{ $route->name ?: 'Route '.$route->id }} ({{ $route->originDistrict?->name }} → {{ $route->destinationDistrict?->name }})</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Service type <span class="text-slate-400">(blank = all services)</span></span>
                <select name="service_type" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All services</option>
                    @foreach ($serviceTypes as $type)
                        <option value="{{ $type }}" @selected(old('service_type') === $type)>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Commitment (hours)</span>
                <input name="commitment_hours" type="number" min="1" max="2160" value="{{ old('commitment_hours', $defaults['commitment_hours'] ?? 72) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Evaluation parameters</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <label class="block text-sm"><span class="font-medium text-slate-700">Commitment clock starts at</span>
                <select name="basis" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($bases as $basis)
                        <option value="{{ $basis }}" @selected(old('basis', 'registered_at') === $basis)>{{ $basis === 'first_scan' ? 'First scan event' : 'Registration' }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">At-risk ratio</span>
                <input name="at_risk_ratio" type="number" step="0.001" min="0.1" max="0.99" value="{{ old('at_risk_ratio', $defaults['at_risk_ratio'] ?? 0.5) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <span class="mt-1 block text-[11px] text-slate-500">Share of the commitment after which a parcel is flagged at risk (e.g. 0.5 = half-way).</span>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Stale scan after (hours)</span>
                <input name="stale_after_hours" type="number" min="1" max="2160" value="{{ old('stale_after_hours', $defaults['stale_after_hours'] ?? 24) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Auto-trace after (hours)</span>
                <input name="auto_trace_after_hours" type="number" min="1" max="2160" value="{{ old('auto_trace_after_hours', $defaults['auto_trace_after_hours'] ?? 12) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Escalate trace after (hours)</span>
                <input name="escalate_after_hours" type="number" min="1" max="2160" value="{{ old('escalate_after_hours', $defaults['escalate_after_hours'] ?? 24) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Severe breach ratio</span>
                <input name="severe_ratio" type="number" step="0.01" min="1" max="5" value="{{ old('severe_ratio', $defaults['severe_ratio'] ?? 1.5) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <span class="mt-1 block text-[11px] text-slate-500">Elapsed ÷ commitment above which a breach is severe (critical).</span>
            </label>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Validity</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm"><span class="font-medium text-slate-700">Effective from</span>
                <input name="effective_from" type="date" value="{{ old('effective_from', now()->toDateString()) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Effective to <span class="text-slate-400">(optional)</span></span>
                <input name="effective_to" type="date" value="{{ old('effective_to') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
        </div>
        <input type="hidden" name="active" value="0">
        <label class="mt-4 flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="active" value="1" @checked(old('active', '1') === '1') class="rounded border-slate-300"> Active immediately</label>
    </section>

    <div class="flex flex-wrap gap-3">
        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Save standard</button>
        <a href="{{ route('macra.standards.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
    </div>
</form>
@endsection
