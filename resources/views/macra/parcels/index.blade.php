@extends('layouts.app')

@section('title', 'Parcels')
@section('heading', 'Parcels')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('macra.parcels.index') }}" class="grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 text-sm shadow-sm sm:grid-cols-2 lg:grid-cols-6">
        <input name="q" value="{{ request('q') }}" placeholder="Tracking number" class="rounded-lg border border-slate-300 px-3 py-2 lg:col-span-1">
        <select name="operator_id" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">All operators</option>
            @foreach ($operators as $operator)
                <option value="{{ $operator->id }}" @selected((string) request('operator_id') === (string) $operator->id)>{{ $operator->name }}</option>
            @endforeach
        </select>
        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">Any status</option>
            @foreach (\App\Enums\ParcelStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="service_state" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">Any standard state</option>
            @foreach (\App\Enums\ServiceState::cases() as $state)
                <option value="{{ $state->value }}" @selected(request('service_state') === $state->value)>{{ $state->label() }}</option>
            @endforeach
        </select>
        <label class="flex items-center gap-2 px-1 text-xs text-slate-600"><input type="checkbox" name="mismatch" value="1" @checked(request('mismatch') === '1') class="rounded border-slate-300"> Tariff mismatch only</label>
        <div class="flex gap-2">
            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
            <a href="{{ route('macra.parcels.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Tracking no</th>
                        <th class="px-4 py-3">Operator</th>
                        <th class="px-4 py-3">Route</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Standard</th>
                        <th class="px-4 py-3">Risk</th>
                        <th class="px-4 py-3">Flags</th>
                        <th class="px-4 py-3">Registered</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($parcels as $parcel)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('macra.parcels.show', $parcel) }}" class="font-mono font-semibold text-indigo-600 hover:underline">{{ $parcel->tracking_no }}</a></td>
                            <td class="px-4 py-3 text-xs">{{ $parcel->operator?->name }}</td>
                            <td class="px-4 py-3 text-xs">{{ $parcel->originDistrict?->name }} → {{ $parcel->destinationDistrict?->name }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $parcel->statusEnum()->badgeClasses() }}">{{ $parcel->statusEnum()->label() }}</span></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $parcel->serviceStateEnum()->badgeClasses() }}">{{ $parcel->serviceStateEnum()->label() }}</span></td>
                            <td class="px-4 py-3 text-xs">{{ $parcel->risk_band ? $parcel->risk_score.' · '.$parcel->risk_band : '—' }}</td>
                            <td class="px-4 py-3">@if ($parcel->tariff_mismatch)<span class="rounded-full bg-orange-100 px-2 py-0.5 text-[10px] font-semibold text-orange-800">Tariff</span>@else<span class="text-xs text-slate-400">—</span>@endif</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $parcel->registered_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No parcels match these filters.</td></tr>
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
