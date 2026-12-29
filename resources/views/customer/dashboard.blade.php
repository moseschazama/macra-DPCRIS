@extends('layouts.app')

@section('title', 'My parcels')
@section('heading', 'My parcel centre')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><p class="text-sm text-slate-500">Signed in as {{ $customer->name }}</p><h2 class="text-xl font-bold text-slate-900">All linked parcels</h2></div>
        <div class="flex gap-2"><a href="{{ route('customer.messages') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Messages</a><a href="{{ route('customer.addresses') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Addresses</a><a href="{{ route('portal.track') }}" class="rounded-lg bg-[#087E8B] px-4 py-2 text-sm font-semibold text-white">Track parcel</a></div>
    </div>
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">Total parcels</p><p class="mt-2 text-3xl font-bold">{{ $parcels->count() }}</p></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">In progress</p><p class="mt-2 text-3xl font-bold">{{ $parcels->whereNotIn('status', ['collected','cancelled','returned'])->count() }}</p></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5"><p class="text-xs font-bold uppercase text-slate-500">Complaints</p><p class="mt-2 text-3xl font-bold">{{ $complaints->count() }}</p></div>
    </div>
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="border-b border-slate-100 px-5 py-4"><h3 class="font-bold text-slate-900">Parcel history</h3></div>
        <div class="divide-y divide-slate-100">
            @forelse ($parcels as $parcel)
                <a href="{{ route('portal.track', ['tracking_no' => $parcel->tracking_no]) }}" class="block px-5 py-4 hover:bg-slate-50">
                    <div class="flex items-center justify-between gap-3"><p class="font-mono font-bold text-slate-900">{{ $parcel->tracking_no }}</p><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ $parcel->statusEnum()->label() }}</span></div>
                    <p class="mt-1 text-sm text-slate-600">{{ $parcel->originDistrict?->name }} → {{ $parcel->destinationDistrict?->name }}</p>
                </a>
            @empty
                <p class="px-5 py-10 text-center text-sm text-slate-500">No parcels are currently linked to this account.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
