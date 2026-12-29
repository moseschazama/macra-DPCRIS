@extends('layouts.app')

@section('title', 'Reports')
@section('heading', $operator->name.' · Reports')

@section('content')
@php
    $alertLabels = [
        'delay_risk' => 'Delay risk',
        'standard_breach' => 'Service standard breach',
        'stale_scan' => 'Stale scan',
        'missing_milestone' => 'Missing milestone',
        'exception_reported' => 'Exception reported',
        'licence_expired' => 'Licence expired',
        'licence_invalid' => 'Licence invalid',
        'licence_not_covered' => 'Service not covered by licence',
        'tariff_mismatch' => 'Tariff mismatch',
    ];
    $maxDest = $byDestination->max('count') ?: 1;
    $maxAlert = $topAlerts->max() ?: 1;
@endphp

<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">On-time delivery</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ $summary['on_time_rate'] !== null ? $summary['on_time_rate'].'%' : '—' }}</p><p class="mt-1 text-xs text-slate-500">{{ $summary['delivered_on_time'] }} on time · {{ $summary['delivered_late'] }} late</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Service state (active)</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ $summary['delayed_parcels'] }} <span class="text-base font-semibold text-amber-600">/ {{ $summary['at_risk_parcels'] }}</span></p><p class="mt-1 text-xs text-slate-500">delayed / at risk of {{ number_format($summary['active_parcels']) }} active</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Charges applied vs expected</p><p class="mt-1 text-xl font-bold text-slate-900">MWK {{ number_format($summary['revenue_applied_mwk'], 0) }}</p><p class="mt-1 text-xs text-slate-500">expected MWK {{ number_format($summary['revenue_expected_mwk'], 0) }} · {{ $summary['tariff_mismatch_count'] }} mismatch(es)</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Compliance workload</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ $summary['open_alerts'] }}</p><p class="mt-1 text-xs text-slate-500">{{ $summary['open_traces'] }} trace(s) · {{ $summary['open_complaints'] }} complaint(s) open</p></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Parcels by destination district</h2>
            @if ($byDestination->isEmpty())
                <p class="mt-3 text-sm text-slate-500">No parcel data yet.</p>
            @else
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ($byDestination as $district => $row)
                        <li>
                            <div class="flex items-center justify-between gap-2"><span class="font-medium text-slate-800">{{ $district }}</span><span class="text-xs text-slate-500">{{ $row['count'] }} total · {{ $row['active'] }} active · {{ $row['delayed'] }} delayed</span></div>
                            <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-100"><div class="h-2 rounded-full bg-indigo-500" style="width: {{ max(4, round($row['count'] / $maxDest * 100)) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Alerts by rule</h2>
            @if ($topAlerts->isEmpty())
                <p class="mt-3 text-sm text-slate-500">No alerts have been raised.</p>
            @else
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ($topAlerts as $type => $total)
                        <li>
                            <div class="flex items-center justify-between gap-2"><span class="font-medium text-slate-800">{{ $alertLabels[$type] ?? ucfirst(str_replace('_', ' ', $type)) }}</span><span class="text-xs font-semibold text-slate-600">{{ $total }}</span></div>
                            <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-100"><div class="h-2 rounded-full bg-rose-500" style="width: {{ max(4, round($total / $maxAlert * 100)) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <p class="text-xs text-slate-500">Figures are computed live from the demo dataset (labelled MOCK). A scheduled evaluation refreshes service states and risk scores every 15 minutes, and on every new event.</p>
</div>
@endsection
