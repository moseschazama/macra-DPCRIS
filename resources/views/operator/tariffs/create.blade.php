@extends('layouts.app')

@section('title', 'Add tariff')
@section('heading', 'Add a tariff')

@section('content')
<form method="POST" action="{{ route('operator.tariffs.store') }}" class="max-w-3xl space-y-6">
    @csrf
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Tariff details</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm"><span class="font-medium text-slate-700">Route <span class="text-slate-400">(optional — blank applies to all routes)</span></span>
                <select name="route_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">All routes</option>
                    @foreach ($routes as $route)
                        <option value="{{ $route->id }}" @selected((int) old('route_id') === $route->id)>{{ $route->name ?: 'Route '.$route->id }} ({{ $route->originDistrict?->name }} → {{ $route->destinationDistrict?->name }})</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Service type</span>
                <select name="service_type" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($serviceTypes as $type)
                        <option value="{{ $type }}" @selected(old('service_type', 'standard') === $type)>{{ ucfirst(str_replace('_', ' ', $type)) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Weight band</span>
                <select name="weight_band_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($bands as $band)
                        <option value="{{ $band->id }}" @selected((int) old('weight_band_id') === $band->id)>{{ $band->label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Amount (MWK)</span>
                <input name="amount_mwk" type="number" step="0.01" min="0" value="{{ old('amount_mwk') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Effective from</span>
                <input name="effective_from" type="date" value="{{ old('effective_from', now()->toDateString()) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Effective to <span class="text-slate-400">(optional)</span></span>
                <input name="effective_to" type="date" value="{{ old('effective_to') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm sm:col-span-2"><span class="font-medium text-slate-700">Approval reference <span class="text-slate-400">(optional, e.g. MACRA tariff approval)</span></span>
                <input name="approval_ref" value="{{ old('approval_ref') }}" maxlength="80" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
        </div>
    </section>
    <div class="flex flex-wrap gap-3">
        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Save tariff</button>
        <a href="{{ route('operator.tariffs.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
    </div>
</form>
@endsection
