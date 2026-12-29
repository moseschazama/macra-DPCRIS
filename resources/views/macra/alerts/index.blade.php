@extends('layouts.app')

@section('title', 'Alerts')
@section('heading', 'Compliance alerts')

@section('content')
@php
    $alertTypes = ['delay_risk' => 'Delay risk (SL-01)', 'standard_breach' => 'Service standard breach (SL-03)', 'stale_scan' => 'Stale scan (SL-02)', 'missing_milestone' => 'Missing milestone (OD-01)', 'exception_reported' => 'Exception reported (OD-05)', 'licence_expired' => 'Licence expired (LN-01)', 'licence_invalid' => 'Licence invalid (LN-01)', 'licence_not_covered' => 'Licence not covered (LN-02)', 'tariff_mismatch' => 'Tariff mismatch (TR-01)'];
@endphp
<div class="space-y-5">
    <form method="GET" action="{{ route('macra.alerts.index') }}" class="grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 text-sm shadow-sm sm:grid-cols-2 lg:grid-cols-6">
        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">Any status</option>
            @foreach (\App\Enums\AlertStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="severity" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">Any severity</option>
            @foreach (\App\Enums\AlertSeverity::cases() as $severity)
                <option value="{{ $severity->value }}" @selected(request('severity') === $severity->value)>{{ $severity->label() }}</option>
            @endforeach
        </select>
        <select name="type" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">Any type</option>
            @foreach ($alertTypes as $value => $label)
                <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="operator_id" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">All operators</option>
            @foreach ($operators as $operator)
                <option value="{{ $operator->id }}" @selected((string) request('operator_id') === (string) $operator->id)>{{ $operator->name }}</option>
            @endforeach
        </select>
        <div class="flex gap-2 lg:col-span-2">
            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
            <a href="{{ route('macra.alerts.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Alert</th>
                        <th class="px-4 py-3">Rule</th>
                        <th class="px-4 py-3">Operator</th>
                        <th class="px-4 py-3">Parcel</th>
                        <th class="px-4 py-3">Severity</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Last detected</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($alerts as $alert)
                        @php $severity = \App\Enums\AlertSeverity::tryFrom($alert->severity); @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('macra.alerts.show', $alert) }}" class="font-medium text-slate-900 hover:text-indigo-600">{{ $alert->title }}</a></td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $alert->rule_code }}</td>
                            <td class="px-4 py-3 text-xs">{{ $alert->operator?->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs">@if ($alert->parcel)<a href="{{ route('macra.parcels.show', $alert->parcel) }}" class="text-indigo-600 hover:underline">{{ $alert->parcel->tracking_no }}</a>@else — @endif</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $severity?->badgeClasses() ?? 'bg-slate-100 text-slate-600' }}">{{ $severity?->label() ?? ucfirst($alert->severity) }}</span></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $alert->statusEnum()->badgeClasses() }}">{{ $alert->statusEnum()->label() }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $alert->last_detected_at?->format('d M Y H:i') }} (x{{ $alert->detected_count }})</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('macra.alerts.show', $alert) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Review</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No alerts match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($alerts->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $alerts->links() }}</div>
        @endif
    </div>
</div>
@endsection
