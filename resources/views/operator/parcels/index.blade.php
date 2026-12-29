@extends('layouts.app')

@section('title', 'Parcels')
@section('heading', 'Parcels')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('operator.parcels.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
            <input name="q" value="{{ request('q') }}" placeholder="Tracking number" class="w-44 rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
            <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                <option value="">All statuses</option>
                @foreach (\App\Enums\ParcelStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <select name="service_state" class="rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
                <option value="">All service states</option>
                @foreach (\App\Enums\ServiceState::cases() as $state)
                    <option value="{{ $state->value }}" @selected(request('service_state') === $state->value)>{{ $state->label() }}</option>
                @endforeach
            </select>
            <label class="flex items-center gap-1.5 text-xs text-slate-600"><input type="checkbox" name="mismatch" value="1" @checked(request('mismatch') === '1') class="rounded border-slate-300"> Tariff mismatch</label>
            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
        </form>
        @if (auth()->user()->hasPermission('parcels.manage'))
            <a href="{{ route('operator.parcels.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Register parcel</a>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Tracking</th>
                        <th class="px-4 py-3">Route</th>
                        <th class="px-4 py-3">Service</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Service state</th>
                        <th class="px-4 py-3">Risk</th>
                        <th class="px-4 py-3">Registered</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($parcels as $parcel)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('operator.parcels.show', $parcel) }}" class="font-mono font-semibold text-indigo-600 hover:underline">{{ $parcel->tracking_no }}</a>
                                @if ($parcel->tariff_mismatch)
                                    <span class="ml-1 rounded-full bg-orange-100 px-1.5 py-0.5 text-[10px] font-semibold text-orange-800">Tariff</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $parcel->originDistrict?->name }} → {{ $parcel->destinationDistrict?->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ ucfirst(str_replace('_', ' ', $parcel->service_type ?? 'standard')) }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $parcel->statusEnum()->badgeClasses() }}">{{ $parcel->statusEnum()->label() }}</span></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $parcel->serviceStateEnum()->badgeClasses() }}">{{ $parcel->serviceStateEnum()->label() }}</span></td>
                            <td class="px-4 py-3 text-slate-700">{{ $parcel->risk_score ?? '—' }} @if ($parcel->risk_band)<span class="text-xs text-slate-500">({{ $parcel->risk_band }})</span>@endif</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $parcel->registered_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No parcels match the current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($parcels->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $parcels->links() }}</div>
        @endif
    </div>
</div>
@endsection
