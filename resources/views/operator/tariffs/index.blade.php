@extends('layouts.app')

@section('title', 'Tariffs')
@section('heading', 'Tariffs')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Approved tariffs your operator charges. Every parcel registration is checked against the tariff active at that time.</p>
        @if (auth()->user()->hasPermission('tariffs.manage'))
            <a href="{{ route('operator.tariffs.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Add tariff</a>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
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
                            <td class="px-4 py-3 text-slate-700">
                                @if ($tariff->route)
                                    {{ $tariff->route->name ?? '' }} <span class="text-xs text-slate-500">({{ $tariff->route->originDistrict?->name }} → {{ $tariff->route->destinationDistrict?->name }})</span>
                                @else
                                    <span class="text-slate-500">All routes</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', $tariff->service_type)) }}</td>
                            <td class="px-4 py-3">{{ $tariff->weightBand?->label ?? '—' }}</td>
                            <td class="px-4 py-3 font-medium">{{ number_format((float) $tariff->amount_mwk, 2) }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $tariff->effective_from?->toDateString() }} → {{ $tariff->effective_to?->toDateString() ?? 'open' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $tariff->approval_ref ?? '—' }}</td>
                            <td class="px-4 py-3"><span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">{{ ucfirst($tariff->status ?? 'active') }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No tariffs recorded yet. Add one to enable tariff compliance checks.</td></tr>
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
