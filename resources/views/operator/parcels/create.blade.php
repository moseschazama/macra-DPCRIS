@extends('layouts.app')

@section('title', 'Register parcel')
@section('heading', 'Register a new parcel')

@section('content')
<form method="POST" action="{{ route('operator.parcels.store') }}" class="max-w-4xl space-y-6">
    @csrf
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Sender</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm"><span class="font-medium text-slate-700">Full name</span>
                <input name="sender_name" value="{{ old('sender_name') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Phone</span>
                <input name="sender_phone" value="{{ old('sender_phone') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm sm:col-span-2"><span class="font-medium text-slate-700">Email <span class="text-slate-400">(optional)</span></span>
                <input name="sender_email" type="email" value="{{ old('sender_email') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Receiver</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm"><span class="font-medium text-slate-700">Full name</span>
                <input name="receiver_name" value="{{ old('receiver_name') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Phone</span>
                <input name="receiver_phone" value="{{ old('receiver_phone') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm sm:col-span-2"><span class="font-medium text-slate-700">Email <span class="text-slate-400">(optional)</span></span>
                <input name="receiver_email" type="email" value="{{ old('receiver_email') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Journey and charges</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <label class="block text-sm"><span class="font-medium text-slate-700">Origin district</span>
                <select name="origin_district_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select…</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district->id }}" @selected((int) old('origin_district_id') === $district->id)>{{ $district->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Destination district</span>
                <select name="destination_district_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select…</option>
                    @foreach ($districts as $district)
                        <option value="{{ $district->id }}" @selected((int) old('destination_district_id') === $district->id)>{{ $district->name }}</option>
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
            <label class="block text-sm"><span class="font-medium text-slate-700">Weight (kg)</span>
                <input name="weight_kg" type="number" step="0.001" min="0.001" max="1000" value="{{ old('weight_kg') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Declared value (MWK) <span class="text-slate-400">(optional)</span></span>
                <input name="declared_value_mwk" type="number" step="0.01" min="0" value="{{ old('declared_value_mwk') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Tariff charged (MWK) <span class="text-slate-400">(optional)</span></span>
                <input name="applied_tariff_mwk" type="number" step="0.01" min="0" value="{{ old('applied_tariff_mwk') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
        </div>
        <p class="mt-3 text-xs text-slate-500">The platform checks the licence, records a tariff snapshot and computes the commitment due date from the service standard automatically.</p>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Notification consent</h2>
        <div class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
            @foreach (['sender' => 'Sender', 'receiver' => 'Receiver'] as $contact => $contactLabel)
                @foreach (['sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'email' => 'Email'] as $channel => $channelLabel)
                    <label class="flex items-center gap-2">
                        <input type="checkbox" name="consents[{{ $contact }}][{{ $channel }}]" value="1" @checked(old("consents.$contact.$channel"))
                               class="rounded border-slate-300">
                        {{ $contactLabel }} · {{ $channelLabel }}
                    </label>
                @endforeach
            @endforeach
        </div>
    </section>

    <div class="flex flex-wrap gap-3">
        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Register parcel</button>
        <a href="{{ route('operator.parcels.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
    </div>
</form>
@endsection
