<?php
/**
 * @var \App\Models\Agent $agent
 * @var string $token
 */
?>
@extends('layouts.agent')

@section('title', 'DPCRIS Field Agent')

@push('head')
    <meta name="dpcris-agent-token" content="{{ $token }}">
@endpush

@section('content')
<script type="application/json" id="agent-config">{!! json_encode([
    'token' => $token,
    'csrf' => csrf_token(),
    'logoutUrl' => route('logout'),
    'apiBase' => url('/api/v1'),
    'agent' => [
        'name' => auth()->user()->name,
        'email' => auth()->user()->email,
        'employee_no' => $agent->employee_no,
        'operator' => $agent->operator?->name,
        'branch' => $agent->branch?->name,
    ],
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>

<div class="mx-auto flex min-h-screen max-w-2xl flex-col">
    <header class="sticky top-0 z-20 bg-slate-900 px-4 py-3 text-white">
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-[10px] font-semibold uppercase tracking-[0.2em] text-indigo-300">DPCRIS Field Agent</p>
                <h1 class="truncate text-base font-semibold">{{ auth()->user()->name }}</h1>
                <p class="truncate text-xs text-slate-400">{{ $agent->operator?->name }} · {{ $agent->branch?->name }} · {{ $agent->employee_no }}</p>
            </div>
            <div class="flex shrink-0 flex-col items-end gap-1.5">
                <span id="net-status" class="rounded-full bg-slate-700 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-slate-200">Checking…</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-md border border-white/20 px-2 py-1 text-[11px] font-medium text-slate-200 hover:bg-white/10">Sign out</button>
                </form>
            </div>
        </div>
    </header>

    <div class="border-b border-amber-200 bg-amber-50 px-4 py-1.5 text-[10px] font-semibold uppercase tracking-[0.2em] text-amber-800">
        Demo environment · MOCK data · queued captures are encrypted on this device
    </div>

    <main class="flex-1 space-y-4 p-4">
        <div id="agent-log" class="hidden rounded-xl border px-4 py-3 text-sm" role="status"></div>

        <section id="vault-locked" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Unlock the offline vault</h2>
            <p class="mt-1 text-sm text-slate-600">
                Captures saved while offline are encrypted with AES-GCM using a key derived from your passphrase. The passphrase never leaves this device.
            </p>
            <form id="vault-form" class="mt-4 space-y-3">
                <div>
                    <label for="vault-passphrase" class="block text-sm font-medium text-slate-700">Vault passphrase</label>
                    <input id="vault-passphrase" type="password" minlength="6" required autocomplete="current-password"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    <p class="mt-1 text-xs text-slate-500">First time? Choose any passphrase of at least 6 characters — it protects this device's outbox only.</p>
                </div>
                <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Unlock</button>
            </form>
        </section>

        <div id="agent-app" class="hidden space-y-4">
            <section class="grid grid-cols-2 gap-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Queued offline</p>
                    <p id="outbox-count" class="mt-1 text-2xl font-bold text-slate-900">0</p>
                    <p id="outbox-rejected" class="text-xs font-medium text-rose-600"></p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Last sync</p>
                    <p id="last-sync" class="mt-1 text-sm font-semibold text-slate-900">Never</p>
                    <button id="sync-btn" type="button" class="mt-2 rounded-md bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Sync now</button>
                </div>
            </section>

            <nav class="flex gap-1 overflow-x-auto rounded-xl bg-slate-200/70 p-1 text-xs font-semibold" aria-label="Agent sections">
                <button type="button" data-tab="capture" class="agent-tab flex-1 whitespace-nowrap rounded-lg px-3 py-2">Capture parcel</button>
                <button type="button" data-tab="event" class="agent-tab flex-1 whitespace-nowrap rounded-lg px-3 py-2">Record event</button>
                <button type="button" data-tab="outbox" class="agent-tab flex-1 whitespace-nowrap rounded-lg px-3 py-2">Outbox</button>
                <button type="button" data-tab="parcels" class="agent-tab flex-1 whitespace-nowrap rounded-lg px-3 py-2">My parcels</button>
            </nav>

            <section data-panel="capture" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Capture a new parcel</h2>
                <p class="mt-1 text-xs text-slate-500">Saved to the encrypted outbox immediately; sync assigns the tracking number when online.</p>
                <form id="parcel-form" class="mt-4 space-y-4">
                    <fieldset class="space-y-3">
                        <legend class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sender</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <input name="sender_name" placeholder="Sender full name" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="sender_phone" placeholder="Sender phone" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <input name="sender_email" type="email" placeholder="Sender email (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </fieldset>
                    <fieldset class="space-y-3">
                        <legend class="text-xs font-semibold uppercase tracking-wider text-slate-500">Receiver</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <input name="receiver_name" placeholder="Receiver full name" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="receiver_phone" placeholder="Receiver phone" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <input name="receiver_email" type="email" placeholder="Receiver email (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </fieldset>
                    <fieldset class="grid gap-3 sm:grid-cols-2">
                        <legend class="text-xs font-semibold uppercase tracking-wider text-slate-500">Journey</legend>
                        <label class="block text-xs font-medium text-slate-600">Origin district
                            <select name="origin_district_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></select>
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Destination district
                            <select name="destination_district_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></select>
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Service type
                            <select name="service_type" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="standard">Standard</option>
                                <option value="express">Express</option>
                                <option value="freight">Freight</option>
                                <option value="cross_border">Cross-border</option>
                            </select>
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Weight (kg)
                            <input name="weight_kg" type="number" step="0.001" min="0.001" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Tariff charged (MWK)
                            <input name="applied_tariff_mwk" type="number" step="0.01" min="0" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Declared value (MWK)
                            <input name="declared_value_mwk" type="number" step="0.01" min="0" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                    </fieldset>
                    <fieldset>
                        <legend class="text-xs font-semibold uppercase tracking-wider text-slate-500">Consent for notifications</legend>
                        <div class="mt-2 grid gap-2 text-sm sm:grid-cols-2">
                            <label class="flex items-center gap-2"><input type="checkbox" name="consent_sender_sms" class="rounded border-slate-300"> Sender SMS</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="consent_receiver_sms" checked class="rounded border-slate-300"> Receiver SMS</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="consent_receiver_whatsapp" class="rounded border-slate-300"> Receiver WhatsApp</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="consent_receiver_email" class="rounded border-slate-300"> Receiver email</label>
                        </div>
                    </fieldset>
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Save parcel to outbox</button>
                </form>
            </section>

            <section data-panel="event" class="hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Record a parcel event</h2>
                <p class="mt-1 text-xs text-slate-500">Scan the parcel label or type the tracking number. Works offline.</p>
                <form id="event-form" class="mt-4 space-y-4">
                    <div class="flex gap-2">
                        <input name="tracking_no" id="event-tracking-no" placeholder="DP-2026-000001" required class="flex-1 rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm uppercase">
                        <button type="button" id="scan-btn" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Scan</button>
                    </div>
                    <div id="scanner" class="hidden overflow-hidden rounded-xl border border-slate-200"></div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <label class="block text-xs font-medium text-slate-600">Event type
                            <select name="type" id="event-type" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></select>
                        </label>
                        <label class="block text-xs font-medium text-slate-600">When it happened
                            <input name="occurred_at" id="event-occurred-at" type="datetime-local" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                        <label class="block text-xs font-medium text-slate-600">District
                            <select name="district_id" id="event-district" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></select>
                        </label>
                        <label class="block text-xs font-medium text-slate-600">Notes
                            <input name="notes" maxlength="500" placeholder="Optional note" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </label>
                    </div>
                    <div class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                        <span id="geo-status">Location not attached</span>
                        <button type="button" id="geo-btn" class="rounded-md border border-slate-300 bg-white px-2.5 py-1.5 font-semibold text-slate-700 hover:bg-slate-100">Use my location</button>
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Save event to outbox</button>
                </form>
            </section>

            <section data-panel="outbox" class="hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Encrypted outbox</h2>
                        <p class="mt-1 text-xs text-slate-500">Accepted and duplicate items are removed after sync. Rejected items stay here with the server's reason.</p>
                    </div>
                    <button type="button" id="sync-btn-2" class="shrink-0 rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Sync now</button>
                </div>
                <ul id="outbox-list" class="mt-4 space-y-2 text-sm"></ul>
            </section>

            <section data-panel="parcels" class="hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-slate-900">Parcels I registered</h2>
                    <button type="button" id="refresh-btn" class="rounded-md border border-slate-300 px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Refresh</button>
                </div>
                <ul id="parcels-list" class="mt-4 space-y-2 text-sm"></ul>
            </section>
        </div>
    </main>
</div>
@endsection
