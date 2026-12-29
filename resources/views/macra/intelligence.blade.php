@extends('layouts.app')

@section('title', 'National intelligence')
@section('heading', 'District delivery intelligence')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-[#087E8B]">National operational view</p><h2 class="mt-1 text-xl font-bold text-slate-900">District activity and exceptions</h2></div>
        <p class="text-xs text-slate-500">Real platform counts; no simulated geographic metrics.</p>
    </div>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3 text-left">District</th><th class="px-4 py-3 text-left">Region</th><th class="px-4 py-3 text-right">Origin</th><th class="px-4 py-3 text-right">Destination</th><th class="px-4 py-3 text-right">Active</th><th class="px-4 py-3 text-right">Delayed</th><th class="px-4 py-3 text-right">At risk</th><th class="px-4 py-3 text-right">Complaints</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($districts as $row)
                        <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-semibold">{{ $row['district']->name }}</td><td class="px-4 py-3 text-slate-600">{{ $row['district']->region }}</td><td class="px-4 py-3 text-right">{{ number_format($row['origin_parcels']) }}</td><td class="px-4 py-3 text-right">{{ number_format($row['destination_parcels']) }}</td><td class="px-4 py-3 text-right">{{ number_format($row['active_parcels']) }}</td><td class="px-4 py-3 text-right {{ $row['delayed_parcels'] > 0 ? 'font-bold text-rose-700' : '' }}">{{ number_format($row['delayed_parcels']) }}</td><td class="px-4 py-3 text-right {{ $row['at_risk_parcels'] > 0 ? 'font-bold text-amber-700' : '' }}">{{ number_format($row['at_risk_parcels']) }}</td><td class="px-4 py-3 text-right">{{ number_format($row['complaints']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
