@extends('layouts.app')

@section('title', 'Reports')
@section('heading', 'Regulatory reports')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <p class="text-sm text-slate-600">Board-ready overview of postal and courier performance across all licensed operators. Figures are computed live from registered parcel, event, alert, trace and complaint records.</p>
        <div class="flex flex-wrap items-end gap-2">
            <form method="GET" action="{{ route('macra.reports.index') }}" class="flex items-end gap-2">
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
            <a href="{{ route('macra.reports.export', ['format' => 'csv', 'period' => $period]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Download CSV</a>
            <a href="{{ route('macra.reports.export', ['format' => 'pdf', 'period' => $period]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Download PDF</a>
            <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Print</button>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Operators</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ $overview['operators_count'] }}</p><p class="mt-1 text-xs {{ $overview['licence_issues'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $overview['licence_issues'] }} licence issue(s)</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total parcels</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ number_format($overview['total_parcels']) }}</p><p class="mt-1 text-xs text-slate-500">{{ number_format($overview['active_parcels']) }} active · {{ number_format($overview['delayed_parcels']) }} delayed · {{ number_format($overview['at_risk_parcels']) }} at risk</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">On-time rate</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ $overview['on_time_rate'] !== null ? $overview['on_time_rate'].'%' : '—' }}</p><p class="mt-1 text-xs text-slate-500">collected within commitment</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open alerts</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ number_format($overview['open_alerts']) }}</p><p class="mt-1 text-xs text-slate-500">{{ number_format($overview['high_alerts']) }} high/critical · {{ number_format($overview['open_traces']) }} traces ({{ number_format($overview['escalated_traces']) }} escalated)</p></div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open complaints</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($overview['open_complaints']) }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tariff mismatches</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($overview['tariff_mismatch_count']) }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Charges expected</p><p class="mt-1 text-2xl font-bold text-slate-900">MWK {{ number_format($overview['revenue_expected_mwk'], 0) }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Charges applied</p><p class="mt-1 text-2xl font-bold text-slate-900">MWK {{ number_format($overview['revenue_applied_mwk'], 0) }}</p></div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">Operator performance</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Operator</th>
                        <th class="px-4 py-3">Licence</th>
                        <th class="px-4 py-3">Parcels</th>
                        <th class="px-4 py-3">Delivered</th>
                        <th class="px-4 py-3">On-time</th>
                        <th class="px-4 py-3">Late</th>
                        <th class="px-4 py-3">Delayed</th>
                        <th class="px-4 py-3">At risk</th>
                        <th class="px-4 py-3">Avg risk</th>
                        <th class="px-4 py-3">Alerts (high)</th>
                        <th class="px-4 py-3">Traces</th>
                        <th class="px-4 py-3">Complaints</th>
                        <th class="px-4 py-3">Charges applied (MWK)</th>
                        <th class="px-4 py-3">Tariff mismatches</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($operatorSummaries as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('macra.operators.show', $row['operator']) }}" class="font-medium text-indigo-600 hover:underline">{{ $row['operator']->name }}</a></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $row['licence_valid'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $row['licence_valid'] ? 'Valid' : 'Not valid' }}</span></td>
                            <td class="px-4 py-3">{{ number_format($row['total_parcels']) }}</td>
                            <td class="px-4 py-3">{{ number_format($row['delivered_parcels']) }}</td>
                            <td class="px-4 py-3">{{ $row['on_time_rate'] !== null ? $row['on_time_rate'].'%' : '—' }}</td>
                            <td class="px-4 py-3">{{ number_format($row['delivered_late']) }}</td>
                            <td class="px-4 py-3">{{ number_format($row['delayed_parcels']) }}</td>
                            <td class="px-4 py-3">{{ number_format($row['at_risk_parcels']) }}</td>
                            <td class="px-4 py-3">{{ $row['avg_risk_score'] ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $row['open_alerts'] }} ({{ $row['high_alerts'] }})</td>
                            <td class="px-4 py-3">{{ $row['open_traces'] }}</td>
                            <td class="px-4 py-3">{{ $row['open_complaints'] }}</td>
                            <td class="px-4 py-3">{{ number_format($row['revenue_applied_mwk'], 0) }}</td>
                            <td class="px-4 py-3">{{ $row['tariff_mismatch_count'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="14" class="px-4 py-8 text-center text-slate-500">No operator data yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-baseline justify-between gap-2 border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Fees and revenue reconciliation for {{ $period }}</h2>
            <p class="text-xs text-slate-500">Open exceptions: {{ number_format($feeOverview['totals']['open_exceptions']) }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Operator</th>
                        <th class="px-4 py-3">Recorded parcels</th>
                        <th class="px-4 py-3">Declared parcels</th>
                        <th class="px-4 py-3">Recorded charges (MWK)</th>
                        <th class="px-4 py-3">Declared revenue (MWK)</th>
                        <th class="px-4 py-3">Variance (MWK)</th>
                        <th class="px-4 py-3">Fee assessed (MWK)</th>
                        <th class="px-4 py-3">Paid (MWK)</th>
                        <th class="px-4 py-3">Outstanding (MWK)</th>
                        <th class="px-4 py-3">Open exceptions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($feeOverview['operators'] as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('macra.revenue.show', ['operator' => $row['operator'], 'period' => $period]) }}" class="font-medium text-indigo-600 hover:underline">{{ $row['operator']->name }}</a></td>
                            <td class="px-4 py-3">{{ number_format($row['recorded_parcels']) }}</td>
                            <td class="px-4 py-3">{{ $row['declared_parcels'] !== null ? number_format($row['declared_parcels']) : '—' }}</td>
                            <td class="px-4 py-3">{{ number_format($row['charges_mwk'], 0) }}</td>
                            <td class="px-4 py-3">{{ $row['declared_revenue_mwk'] !== null ? number_format((float) $row['declared_revenue_mwk'], 0) : '—' }}</td>
                            <td class="px-4 py-3 {{ $row['revenue_variance_mwk'] !== null && (float) $row['revenue_variance_mwk'] < 0 ? 'text-rose-600' : '' }}">{{ $row['revenue_variance_mwk'] !== null ? number_format((float) $row['revenue_variance_mwk'], 0) : '—' }}</td>
                            <td class="px-4 py-3">{{ $row['assessment'] !== null ? number_format((float) $row['assessed_mwk'], 0) : 'Not assessed' }}</td>
                            <td class="px-4 py-3">{{ $row['assessment'] !== null ? number_format((float) $row['paid_mwk'], 0) : '—' }}</td>
                            <td class="px-4 py-3">{{ $row['assessment'] !== null ? number_format((float) $row['outstanding_mwk'], 0) : '—' }}</td>
                            <td class="px-4 py-3">{{ number_format($row['open_exceptions']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="bg-slate-50 font-semibold text-slate-800">
                    <tr>
                        <td class="px-4 py-3">Total</td>
                        <td class="px-4 py-3">{{ number_format($feeOverview['totals']['recorded_parcels']) }}</td>
                        <td class="px-4 py-3">{{ number_format($feeOverview['totals']['declared_parcels']) }}</td>
                        <td class="px-4 py-3">{{ number_format($feeOverview['totals']['charges_mwk'], 0) }}</td>
                        <td class="px-4 py-3">{{ number_format($feeOverview['totals']['declared_revenue_mwk'], 0) }}</td>
                        <td class="px-4 py-3">{{ number_format($feeOverview['totals']['revenue_variance_mwk'], 0) }}</td>
                        <td class="px-4 py-3">{{ number_format($feeOverview['totals']['assessed_mwk'], 0) }}</td>
                        <td class="px-4 py-3">{{ number_format($feeOverview['totals']['paid_mwk'], 0) }}</td>
                        <td class="px-4 py-3">{{ number_format($feeOverview['totals']['outstanding_mwk'], 0) }}</td>
                        <td class="px-4 py-3">{{ number_format($feeOverview['totals']['open_exceptions']) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4"><h2 class="text-sm font-semibold text-slate-900">Recent audit trail</h2></div>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($auditTrail as $entry)
                <li class="flex flex-wrap items-baseline justify-between gap-2 px-5 py-2.5">
                    <p class="font-medium text-slate-800">{{ $entry['action'] }} <span class="font-normal text-slate-500">· {{ $entry['actor'] }}@if ($entry['entity']) · {{ $entry['entity'] }}@endif</span></p>
                    <p class="text-xs text-slate-500">{{ $entry['when'] }}</p>
                </li>
            @empty
                <li class="px-5 py-6 text-sm text-slate-500">No audit entries yet.</li>
            @endforelse
        </ul>
    </section>

    <p class="text-xs text-slate-500">Demo data is simulated (operators, licences and notifications are labelled MOCK). Report generated {{ now()->format('d M Y H:i') }}.</p>
</div>
@endsection
