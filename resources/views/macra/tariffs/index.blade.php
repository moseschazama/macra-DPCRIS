@extends('layouts.app')

@section('title', 'Tariffs')
@section('heading', 'Approved tariffs')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('macra.tariffs.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
            <select name="operator_id" class="rounded-lg border border-slate-300 px-2.5 py-2">
                <option value="">All operators</option>
                @foreach ($operators as $operator)
                    <option value="{{ $operator->id }}" @selected((string) request('operator_id') === (string) $operator->id)>{{ $operator->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
            <a href="{{ route('macra.tariffs.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </form>
        @if (auth()->user()->hasPermission('tariffs.manage'))
            <a href="{{ route('macra.tariffs.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Approve a tariff</a>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Operator</th>
                        <th class="px-4 py-3">Route</th>
                        <th class="px-4 py-3">Service</th>
                        <th class="px-4 py-3">Weight band</th>
                        <th class="px-4 py-3">Amount (MWK)</th>
                        <th class="px-4 py-3">Effective</th>
                        <th class="px-4 py-3">Approval ref</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tariffs as $tariff)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('macra.operators.show', $tariff->operator_id) }}" class="font-medium text-indigo-600 hover:underline">{{ $tariff->operator?->name }}</a></td>
                            <td class="px-4 py-3 text-xs">{{ $tariff->route ? (($tariff->route->name ?: 'Route '.$tariff->route->id).' ('.$tariff->route->originDistrict?->name.' → '.$tariff->route->destinationDistrict?->name.')') : 'All routes' }}</td>
                            <td class="px-4 py-3 text-xs">{{ ucfirst(str_replace('_', ' ', $tariff->service_type)) }}</td>
                            <td class="px-4 py-3 text-xs">{{ $tariff->weightBand?->label }}</td>
                            <td class="px-4 py-3 font-semibold">{{ number_format((float) $tariff->amount_mwk, 2) }}</td>
                            <td class="px-4 py-3 text-xs">{{ $tariff->effective_from?->toDateString() }} → {{ $tariff->effective_to?->toDateString() ?? 'open' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $tariff->approval_ref ?? '—' }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $tariff->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst($tariff->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No tariffs recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($tariffs->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $tariffs->links() }}</div>
        @endif
    </div>
</div>
@endsection
