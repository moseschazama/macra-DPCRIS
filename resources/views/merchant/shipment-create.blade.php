@extends('layouts.app')

@section('title', 'Create merchant shipment')
@section('heading', 'Create shipment')

@section('content')
<form method="POST" action="{{ route('merchant.shipments.store') }}" class="mx-auto max-w-4xl rounded-xl border border-slate-200 bg-white p-6">
    @csrf
    <div class="grid gap-4 sm:grid-cols-2">
        <label class="sm:col-span-2"><span class="text-sm font-semibold">External order ID</span><input name="external_order_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        <input name="sender_name" required placeholder="Sender name" class="rounded-lg border border-slate-300 px-3 py-2">
        <input name="sender_phone" required placeholder="Sender phone" class="rounded-lg border border-slate-300 px-3 py-2">
        <input name="receiver_name" required placeholder="Receiver name" class="rounded-lg border border-slate-300 px-3 py-2">
        <input name="receiver_phone" required placeholder="Receiver phone" class="rounded-lg border border-slate-300 px-3 py-2">
        <select name="origin_district_id" required class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Origin district</option>@foreach($districts as $district)<option value="{{ $district->id }}">{{ $district->name }}</option>@endforeach</select>
        <select name="destination_district_id" required class="rounded-lg border border-slate-300 px-3 py-2"><option value="">Destination district</option>@foreach($districts as $district)<option value="{{ $district->id }}">{{ $district->name }}</option>@endforeach</select>
        <select name="service_type" required class="rounded-lg border border-slate-300 px-3 py-2"><option value="standard">Standard</option><option value="express">Express</option><option value="freight">Freight</option><option value="cross_border">Cross-border</option></select>
        <input name="weight_kg" required type="number" min="0.001" step="0.001" placeholder="Weight (kg)" class="rounded-lg border border-slate-300 px-3 py-2">
        <input name="declared_value_mwk" type="number" min="0" placeholder="Declared value MWK (optional)" class="rounded-lg border border-slate-300 px-3 py-2">
    </div>
    <div class="mt-5 flex gap-2"><button class="rounded-lg bg-[#087E8B] px-5 py-2.5 text-sm font-semibold text-white">Register shipment</button><a href="{{ route('merchant.dashboard') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700">Cancel</a></div>
</form>
@endsection
