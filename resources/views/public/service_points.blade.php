@extends('layouts.public')

@section('title', 'Service points')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-xs font-bold uppercase tracking-[0.2em] text-[#087E8B]">Courier network</p><h1 class="mt-2 text-3xl font-bold">Find a service point</h1></div>
        <form method="GET" action="{{ route('portal.service_points') }}" class="flex gap-2">
            <select name="district_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">All districts</option>@foreach($districts as $district)<option value="{{ $district->id }}" @selected($districtId === $district->id)>{{ $district->name }}</option>@endforeach</select>
            <select name="operator_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">All operators</option>@foreach($operators as $operator)<option value="{{ $operator->id }}" @selected($operatorId === $operator->id)>{{ $operator->name }}</option>@endforeach</select>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Filter</button>
        </form>
    </div>
    <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse($branches as $branch)
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $branch->operator?->name }}</p>
                <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $branch->name }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $branch->address ?: 'Address not recorded' }}</p>
                <p class="mt-1 text-xs font-semibold text-[#087E8B]">{{ $branch->district?->name }} · {{ $branch->code }}</p>
            </article>
        @empty
            <p class="col-span-full rounded-xl border border-dashed border-slate-300 py-10 text-center text-sm text-slate-500">No active service points match this district.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $branches->links() }}</div>
</div>
@endsection
