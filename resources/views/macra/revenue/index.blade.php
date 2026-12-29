@extends('layouts.app')

@section('title', 'Fees and revenue')
@section('heading', 'Fee assessment and revenue assurance')

@section('content')
<div class="space-y-5">
    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <form method="GET" action="{{ route('macra.revenue.index') }}" class="flex flex-wrap items-end gap-2 text-sm">
            <label class="flex flex-col gap-1">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Period</span>
                <select name="period" class="rounded-lg border border-slate-300 px-2.5 py-2">
                    @foreach ($periods as $option)
                        <option value="{{ $option }}" @selected($option === $period)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Show period</button>
        </form>

        @if (auth()->user()->hasPermission('fees.manage'))
            <form method="POST" action="{{ route('macra.revenue.reconcile_all') }}" class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                @csrf
                <input type="hidden" name="period" value="{{ $period }}">
                <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-500">Reconcile every operator for {{ $period }}</button>
                <span class="text-xs text-slate-500">Assesses the fee, compares declarations with recorded charges and raises exceptions. A re-run never duplicates a fee or an exception.</span>
            </form>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Recorded parcels</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ number_format($overview['totals']['recorded_parcels']) }}</p>
            <p class="mt-1 text-xs text-slate-500">Declared {{ number_format($overview['totals']['declared_parcels']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Recorded charges</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">MWK {{ number_format($overview['totals']['charges_mwk'], 0) }}</p>
            <p class="mt-1 text-xs text-slate-500">Tariff expects MWK {{ number_format($overview['totals']['expected_mwk'], 0) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Revenue variance</p>
            <p class="mt-1 text-2xl font-bold {{ abs($overview['totals']['revenue_variance_mwk']) > 0.009 ? 'text-rose-600' : 'text-emerald-600' }}">
                MWK {{ number_format($overview['totals']['revenue_variance_mwk'], 0) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Declared minus recorded charges</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Fees for {{ $period }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">MWK {{ number_format($overview['totals']['assessed_mwk'], 0) }}</p>
            <p class="mt-1 text-xs text-slate-500">Paid MWK {{ number_format($overview['totals']['paid_mwk'], 0) }} · outstanding MWK {{ number_format($overview['totals']['outstanding_mwk'], 0) }}</p>
        </div>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Operator reconciliation for {{ $period }}</h2>
            <p class="text-xs text-slate-500">{{ $overview['totals']['open_exceptions'] }} open exception(s)</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Operator</th>
                        <th class="px-4 py-3">Recorded parcels</th>
                        <th class="px-4 py-3">Declared parcels</th>
                        <th class="px-4 py-3">Volume variance</th>
                        <th class="px-4 py-3">Recorded charges (MWK)</th>
                        <th class="px-4 py-3">Declared revenue (MWK)</th>
                        <th class="px-4 py-3">Revenue variance (MWK)</th>
                        <th class="px-4 py-3">Fee assessed (MWK)</th>
                        <th class="px-4 py-3">Outstanding (MWK)</th>
                        <th class="px-4 py-3">Fee status</th>
                        <th class="px-4 py-3">Open exceptions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($overview['operators'] as $row)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('macra.revenue.show', ['operator' => $row['operator'], 'period' => $period]) }}" class="font-medium text-indigo-600 hover:underline">{{ $row['operator']->name }}</a>
                            </td>
                            <td class="px-4 py-3">{{ number_format($row['recorded_parcels']) }}</td>
                            <td class="px-4 py-3">{{ $row['declared_parcels'] !== null ? number_format($row['declared_parcels']) : '—' }}</td>
                            <td class="px-4 py-3 {{ $row['volume_variance'] !== null && $row['volume_variance'] !== 0 ? 'font-semibold text-rose-600' : '' }}">
                                {{ $row['volume_variance'] !== null ? number_format($row['volume_variance']) : '—' }}
                            </td>
                            <td class="px-4 py-3">{{ number_format($row['charges_mwk'], 0) }}</td>
                            <td class="px-4 py-3">{{ $row['declared_revenue_mwk'] !== null ? number_format($row['declared_revenue_mwk'], 0) : '—' }}</td>
                            <td class="px-4 py-3 {{ $row['revenue_variance_mwk'] !== null && abs($row['revenue_variance_mwk']) > 0.009 ? 'font-semibold text-rose-600' : '' }}">
                                {{ $row['revenue_variance_mwk'] !== null ? number_format($row['revenue_variance_mwk'], 0) : '—' }}
                            </td>
                            <td class="px-4 py-3">{{ $row['assessment'] ? number_format($row['assessed_mwk'], 0) : 'Not assessed' }}</td>
                            <td class="px-4 py-3">{{ $row['assessment'] ? number_format($row['outstanding_mwk'], 0) : '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($row['assessment'])
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $row['assessment']->statusBadgeClasses() }}">{{ $row['assessment']->statusLabel() }}</span>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($row['open_exceptions'] > 0)
                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-800">{{ $row['open_exceptions'] }}</span>
                                @else
                                    <span class="text-xs text-emerald-600">Clear</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-500">
            Recorded figures come from registered parcels and their revenue records. Declared figures come from operator declarations. Fee rate is {{ \App\Models\Setting::getValue('fees.assessment_rate', \App\Services\RevenueAssuranceService::DEFAULT_FEE_RATE) }}% of recorded charges.
        </p>
    </section>

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Open exceptions by type</h2>
            @if ($exceptionCounts->isEmpty())
                <p class="mt-3 text-sm text-slate-500">No open exceptions for this period.</p>
            @else
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($exceptionCounts as $type => $total)
                        <li class="flex items-start justify-between gap-3">
                            <span class="text-slate-700">{{ \App\Models\ReconciliationException::typeLabel($type) }}</span>
                            <span class="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $total }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold text-slate-900">Latest open exceptions</h2>
            @if ($exceptions->isEmpty())
                <p class="mt-3 text-sm text-slate-500">Nothing to review. Run the reconciliation to detect differences.</p>
            @else
                <ul class="mt-3 divide-y divide-slate-100 text-sm">
                    @foreach ($exceptions as $exception)
                        <li class="flex flex-wrap items-start justify-between gap-2 py-2.5">
                            <div class="min-w-0">
                                <p class="font-medium text-slate-900">
                                    <span class="font-mono text-xs text-slate-500">{{ $exception->reference }}</span>
                                    {{ \App\Models\ReconciliationException::typeLabel($exception->type) }}
                                </p>
                                <p class="mt-0.5 text-xs text-slate-600">{{ $exception->operator?->name }} · {{ $exception->description }}</p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $exception->severityBadgeClasses() }}">{{ ucfirst($exception->severity) }}</span>
                                <a href="{{ route('macra.revenue.show', ['operator' => $exception->operator_id, 'period' => $exception->period]) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Review</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
