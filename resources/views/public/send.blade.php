@extends('layouts.public')

@section('title', 'Send a parcel')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
    <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-[#087E8B]">Send a parcel</p>
        <h1 class="mt-3 text-3xl font-bold text-slate-900">Choose a registered courier</h1>
        <p class="mt-3 max-w-2xl text-sm leading-6 text-slate-600">DPCRIS does not replace the operator's counter or collection process. Confirm service coverage and visit an active operator branch before parcel custody is registered.</p>

        <form method="GET" action="{{ route('portal.service_points') }}" class="mt-8 grid gap-4 sm:grid-cols-3">
            <label class="sm:col-span-1"><span class="text-sm font-semibold">District</span><select name="district_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"><option value="">All districts</option>@foreach($districts as $district)<option value="{{ $district->id }}">{{ $district->name }}</option>@endforeach</select></label>
            <label class="sm:col-span-1"><span class="text-sm font-semibold">Operator</span><select name="operator_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"><option value="">All operators</option>@foreach($operators as $operator)<option value="{{ $operator->id }}">{{ $operator->name }}</option>@endforeach</select></label>
            <div class="flex items-end"><button class="w-full rounded-lg bg-[#087E8B] px-5 py-2.5 text-sm font-bold text-white">Find service point</button></div>
        </form>

        <div class="mt-8 grid gap-4 sm:grid-cols-3">
            <div class="rounded-xl border border-slate-200 p-5"><p class="text-xs font-bold text-slate-500">1 · Prepare</p><p class="mt-2 text-sm font-semibold">Sender and receiver details</p></div>
            <div class="rounded-xl border border-slate-200 p-5"><p class="text-xs font-bold text-slate-500">2 · Visit</p><p class="mt-2 text-sm font-semibold">Operator branch or collection point</p></div>
            <div class="rounded-xl border border-slate-200 p-5"><p class="text-xs font-bold text-slate-500">3 · Register</p><p class="mt-2 text-sm font-semibold">Agent captures the national parcel record</p></div>
        </div>
    </div>
</div>
@endsection
