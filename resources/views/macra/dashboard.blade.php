@extends('layouts.app')

@section('title', 'MACRA dashboard')
@section('heading', 'Regulatory overview')

@section('content')
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Licensed operators</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ $overview['operators_count'] }}</p>
            <p class="mt-1 text-xs {{ $overview['licence_issues'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $overview['licence_issues'] }} licence issue(s)</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Parcels</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ number_format($overview['total_parcels']) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($overview['active_parcels']) }} active · {{ number_format($overview['delayed_parcels']) }} delayed · {{ number_format($overview['at_risk_parcels']) }} at risk</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Industry on-time rate</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ $overview['on_time_rate'] !== null ? $overview['on_time_rate'].'%' : '—' }}</p>
            <p class="mt-1 text-xs text-slate-500">across delivered parcels with a commitment</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open alerts</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ number_format($overview['open_alerts']) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($overview['high_alerts']) }} high/critical · {{ number_format($overview['open_traces']) }} traces ({{ number_format($overview['escalated_traces']) }} escalated)</p>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open complaints</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($overview['open_complaints']) }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tariff mismatches</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($overview['tariff_mismatch_count']) }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Charges applied</p><p class="mt-1 text-2xl font-bold text-slate-900">MWK {{ number_format($overview['revenue_applied_mwk'], 0) }}</p><p class="mt-1 text-xs text-slate-500">expected MWK {{ number_format($overview['revenue_expected_mwk'], 0) }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Licence issues</p><p class="mt-1 text-2xl font-bold {{ $overview['licence_issues'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $overview['licence_issues'] }}</p><p class="mt-1 text-xs text-slate-500">operator(s) not currently valid</p></div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Operators at a glance</h2>
            <a href="{{ route('macra.operators.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View operators</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Operator</th>
                        <th class="px-4 py-3">Licence</th>
                        <th class="px-4 py-3">Parcels</th>
                        <th class="px-4 py-3">On-time</th>
                        <th class="px-4 py-3">Delayed / at risk</th>
                        <th class="px-4 py-3">Open alerts</th>
                        <th class="px-4 py-3">Traces</th>
                        <th class="px-4 py-3">Complaints</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($operatorSummaries as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('macra.operators.show', $row['operator']) }}" class="font-medium text-indigo-600 hover:underline">{{ $row['operator']->name }}</a> <span class="text-xs text-slate-500">({{ $row['operator']->short_code }})</span></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $row['licence_valid'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $row['licence_valid'] ? 'Valid' : 'Not valid' }}</span></td>
                            <td class="px-4 py-3">{{ number_format($row['total_parcels']) }}</td>
                            <td class="px-4 py-3">{{ $row['on_time_rate'] !== null ? $row['on_time_rate'].'%' : '—' }}</td>
                            <td class="px-4 py-3">{{ $row['delayed_parcels'] }} / {{ $row['at_risk_parcels'] }}</td>
                            <td class="px-4 py-3">{{ $row['open_alerts'] }}@if ($row['high_alerts'] > 0) <span class="text-xs font-semibold text-rose-600">({{ $row['high_alerts'] }} high)</span>@endif</td>
                            <td class="px-4 py-3">{{ $row['open_traces'] }}</td>
                            <td class="px-4 py-3">{{ $row['open_complaints'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No operators have been onboarded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Recent compliance alerts</h2>
                <a href="{{ route('macra.alerts.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($recentAlerts as $alert)
                    <li class="flex items-start justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('macra.alerts.show', $alert) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-indigo-600">{{ $alert->title }}</a>
                            <p class="truncate text-xs text-slate-500">{{ $alert->operator?->name }} · {{ $alert->parcel?->tracking_no }} · {{ $alert->rule_code }} · {{ $alert->last_detected_at?->diffForHumans() }}</p>
                        </div>
                        <div class="flex shrink-0 gap-1.5">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $alert->statusEnum()->badgeClasses() }}">{{ $alert->statusEnum()->label() }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ \App\Enums\AlertSeverity::tryFrom($alert->severity)?->badgeClasses() ?? 'bg-slate-100 text-slate-600' }}">{{ ucfirst($alert->severity) }}</span>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">No alerts recorded.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Audit trail</h2>
                <a href="{{ route('macra.audit.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Open audit</a>
            </div>
            <ul class="divide-y divide-slate-100 text-sm">
                @forelse ($auditTrail as $entry)
                    <li class="px-5 py-2.5">
                        <p class="font-medium text-slate-800">{{ $entry['action'] }} <span class="font-normal text-slate-500">· {{ $entry['actor'] }}</span></p>
                        <p class="text-xs text-slate-500">{{ $entry['when'] }}@if ($entry['entity']) · {{ $entry['entity'] }}@endif</p>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">No audit entries yet.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
