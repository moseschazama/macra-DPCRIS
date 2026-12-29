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
    <div class="flex flex-wrap items-end justify-between gap-3">
        <form method="GET" action="{{ route('operator.reports.index') }}" class="flex items-end gap-2">
            <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                Fee period
                <select name="period" onchange="this.form.submit()" class="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800">
                    @foreach ($periods as $option)
                        <option value="{{ $option }}" @selected($option === $period)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <noscript><button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Load period</button></noscript>
        </form>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('operator.reports.export', ['format' => 'csv', 'period' => $period]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Download CSV</a>
            <a href="{{ route('operator.reports.export', ['format' => 'pdf', 'period' => $period]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Download PDF</a>
            <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Print</button>
        </div>
    </div>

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

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-sm font-semibold text-slate-900">Fees and revenue for {{ $period }}</h2>
            <p class="text-xs text-slate-500">Figures come from your recorded parcels and the MACRA assessment.</p>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Recorded charges</p><p class="mt-1 text-lg font-bold text-slate-900">MWK {{ number_format($recorded['charges_mwk'], 0) }}</p><p class="mt-1 text-xs text-slate-500">{{ number_format($recorded['parcels']) }} parcel(s) registered</p></div>
            <div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Declared revenue</p><p class="mt-1 text-lg font-bold text-slate-900">{{ $declaration !== null ? 'MWK '.number_format((float) $declaration->declared_revenue_mwk, 0) : 'No declaration' }}</p><p class="mt-1 text-xs text-slate-500">{{ $declaration !== null ? number_format((int) $declaration->declared_parcels).' parcel(s) declared' : 'Submit a declaration for this period' }}</p></div>
            <div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Fee assessed</p><p class="mt-1 text-lg font-bold text-slate-900">{{ $assessment !== null ? 'MWK '.number_format((float) $assessment->assessed_mwk, 0) : 'Not assessed' }}</p><p class="mt-1 text-xs text-slate-500">{{ $assessment !== null ? 'Due '.$assessment->due_date?->format('d M Y') : 'MACRA has not assessed this period' }}</p></div>
            <div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Fee outstanding</p><p class="mt-1 text-lg font-bold text-slate-900">{{ $assessment !== null ? 'MWK '.number_format((float) $assessment->outstanding_mwk, 0) : '—' }}</p><p class="mt-1 text-xs text-slate-500">@if ($assessment !== null)<span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $assessment->statusBadgeClasses() }}">{{ $assessment->statusLabel() }}</span>@if ($assessment->isOverdue()) <span class="font-semibold text-rose-600">Overdue</span>@endif @else No assessment yet @endif</p></div>
        </div>

        <div class="mt-5 border-t border-slate-100 pt-4">
            <h3 class="text-sm font-semibold text-slate-900">Open reconciliation exceptions ({{ $exceptions->count() }})</h3>
            @if ($exceptions->isEmpty())
                <p class="mt-2 text-sm text-slate-500">No open exceptions for this period.</p>
            @else
                <div class="mt-3 overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <tr><th class="px-3 py-2">Reference</th><th class="px-3 py-2">Type</th><th class="px-3 py-2">Severity</th><th class="px-3 py-2">Detail</th><th class="px-3 py-2">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($exceptions as $exception)
                                <tr>
                                    <td class="px-3 py-2 font-mono text-xs text-slate-700">{{ $exception->reference }}</td>
                                    <td class="px-3 py-2 text-slate-800">{{ \App\Models\ReconciliationException::typeLabel($exception->type) }}</td>
                                    <td class="px-3 py-2"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $exception->severityBadgeClasses() }}">{{ ucfirst($exception->severity) }}</span></td>
                                    <td class="px-3 py-2 text-slate-600">{{ $exception->description }}</td>
                                    <td class="px-3 py-2"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $exception->badgeClasses() }}">{{ \App\Models\ReconciliationException::statusLabel($exception->status) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>

    <p class="text-xs text-slate-500">Figures are computed live from the demo dataset (labelled MOCK). A scheduled evaluation refreshes service states and risk scores every 15 minutes, and on every new event.</p>
</div>
@endsection
