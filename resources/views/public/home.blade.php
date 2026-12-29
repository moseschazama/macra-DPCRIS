@extends('layouts.public')

@section('title', 'Home')

@section('content')
<section class="relative overflow-hidden bg-slate-900 text-white">
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_20%_20%,rgba(99,102,241,0.35),transparent_55%),radial-gradient(circle_at_80%_0%,rgba(20,184,166,0.25),transparent_45%)]"></div>
    <div class="relative mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-[1.15fr_0.85fr] lg:py-24">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.25em] text-indigo-300">Malawi Communications Regulatory Authority</p>
            <h1 class="mt-4 max-w-2xl text-4xl font-bold leading-tight tracking-tight sm:text-5xl">Postal and courier oversight, in real time.</h1>
            <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-300">
                DPCRIS connects licensed courier operators, MACRA and the public on one platform: compliant parcel registration,
                transparent tracking, service standard monitoring, explainable delay risk and a closed loop for public complaints.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('portal.track') }}" class="rounded-lg bg-indigo-500 px-5 py-2.5 text-sm font-semibold text-white shadow hover:bg-indigo-400">Track a parcel</a>
                <a href="{{ route('portal.complaints') }}" class="rounded-lg border border-white/25 px-5 py-2.5 text-sm font-semibold text-white hover:bg-white/10">Lodge a complaint</a>
                <a href="{{ route('login') }}" class="rounded-lg border border-white/25 px-5 py-2.5 text-sm font-semibold text-white hover:bg-white/10">Staff sign in</a>
            </div>
            <dl class="mt-10 grid max-w-lg grid-cols-2 gap-4 sm:grid-cols-4">
                @foreach ([['Licensed operators', $stats['operators']], ['Parcels registered', $stats['parcels']], ['Compliance alerts', $stats['alerts']], ['Trace cases', $stats['traces']]] as [$label, $value])
                    <div class="rounded-xl border border-white/10 bg-white/5 p-4">
                        <dt class="text-[11px] font-medium uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                        <dd class="mt-1 text-2xl font-bold">{{ number_format($value) }}</dd>
                    </div>
                @endforeach
            </dl>
            <p class="mt-3 text-[11px] text-slate-400">National service indicators sourced from recorded platform activity.</p>
        </div>

        <div class="rounded-2xl border border-white/10 bg-white/10 p-6 backdrop-blur">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-teal-300">National tracking</p>
            <h2 class="mt-3 text-2xl font-bold">Find your parcel</h2>
            <form method="GET" action="{{ route('portal.track') }}" class="mt-5">
                <label for="home-tracking" class="sr-only">Tracking number</label>
                <input id="home-tracking" name="tracking_no" required placeholder="Enter tracking number" class="w-full rounded-lg border-0 px-4 py-3 font-mono text-sm text-slate-900 uppercase">
                <button type="submit" class="mt-3 w-full rounded-lg bg-[#087E8B] px-4 py-3 text-sm font-bold text-white hover:bg-[#076a75]">Track parcel</button>
            </form>
            <div class="mt-5 grid grid-cols-2 gap-3 text-xs text-slate-300">
                <a href="{{ route('customer.register') }}" class="rounded-lg border border-white/15 p-3 hover:bg-white/10">Create customer account</a>
                <a href="{{ route('merchant.register') }}" class="rounded-lg border border-white/15 p-3 hover:bg-white/10">Join as a merchant</a>
            </div>
        </div>
    </div>
</section>

<section class="mx-auto max-w-7xl px-4 py-14 sm:px-6">
    <div class="max-w-2xl">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600">One platform, five connected layers</p>
        <h2 class="mt-2 text-2xl font-bold text-slate-900 sm:text-3xl">From the counter to the regulator's dashboard</h2>
    </div>
    <div class="mt-8 grid gap-4 md:grid-cols-2 lg:grid-cols-5">
        @foreach ([
            ['Capture', 'Offline-first field agent PWA and CSV/API intake register parcels and scan milestone events with idempotent sync.'],
            ['Engine', 'Licence, tariff and service standard rules evaluate every parcel; explainable delay risk scores every active shipment.'],
            ['Bridge', 'Licensed operators, branches and agents connect to MACRA through a scoped partner API and validated licensing registry.'],
            ['Connect', 'Consumers track parcels, verify identity with a one-time code, chat with a grounded assistant and consent to notifications.'],
            ['Response', 'Compliance alerts open trace cases, complaints move through a tracked workflow, and every action is hash-chained for audit.'],
        ] as [$name, $copy])
            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-bold text-indigo-600">{{ $name }}</h3>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $copy }}</p>
            </div>
        @endforeach
    </div>
</section>

<section class="border-y border-slate-200 bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[1fr_1fr]">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">Built for trust, privacy and evidence</h2>
            <ul class="mt-6 space-y-4 text-sm text-slate-600">
                <li class="flex gap-3"><span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">1</span><span><strong class="text-slate-900">Privacy by default.</strong> Sender and receiver names, phones and emails are masked until a one-time code sent to the contact is verified.</span></li>
                <li class="flex gap-3"><span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">2</span><span><strong class="text-slate-900">Explainable risk.</strong> Delay risk is a deterministic, documented rule set — every alert shows the factors and evidence behind it.</span></li>
                <li class="flex gap-3"><span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">3</span><span><strong class="text-slate-900">Tamper-evident records.</strong> Parcel events and audit entries are hash-chained; integrity can be verified at any time.</span></li>
                <li class="flex gap-3"><span class="mt-0.5 grid h-6 w-6 shrink-0 place-items-center rounded-full bg-emerald-100 text-xs font-bold text-emerald-700">4</span><span><strong class="text-slate-900">Works offline.</strong> Field agents capture scans without a network connection; the phone stores encrypted queued events and syncs when back online.</span></li>
            </ul>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <a href="{{ route('portal.track') }}" class="rounded-xl border border-slate-200 bg-slate-50 p-5 transition hover:border-indigo-300 hover:bg-white">
                <h3 class="font-semibold text-slate-900">Track a parcel</h3>
                <p class="mt-1 text-sm text-slate-600">See status, operator and event history. Verify with an OTP to reveal personal details.</p>
            </a>
            <a href="{{ route('portal.chat') }}" class="rounded-xl border border-slate-200 bg-slate-50 p-5 transition hover:border-indigo-300 hover:bg-white">
                <h3 class="font-semibold text-slate-900">Ask the assistant</h3>
                <p class="mt-1 text-sm text-slate-600">Plain-language answers about a parcel, grounded strictly in its recorded data. English and Chichewa.</p>
            </a>
            <a href="{{ route('portal.complaints') }}" class="rounded-xl border border-slate-200 bg-slate-50 p-5 transition hover:border-indigo-300 hover:bg-white">
                <h3 class="font-semibold text-slate-900">Lodge a complaint</h3>
                <p class="mt-1 text-sm text-slate-600">Submit evidence, follow operator responses and rate the outcome.</p>
            </a>
            <a href="{{ route('portal.api_docs') }}" class="rounded-xl border border-slate-200 bg-slate-50 p-5 transition hover:border-indigo-300 hover:bg-white">
                <h3 class="font-semibold text-slate-900">API documentation</h3>
                <p class="mt-1 text-sm text-slate-600">OpenAPI reference for operator connectors and agent applications.</p>
            </a>
        </div>
    </div>
</section>
@endsection
