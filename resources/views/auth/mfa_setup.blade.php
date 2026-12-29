@extends('layouts.public')

@section('title', 'Set up two-factor authentication')

@section('content')
<div class="mx-auto max-w-xl px-4 py-12 sm:px-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600">Two-factor authentication</p>
        <h1 class="mt-2 text-xl font-bold text-slate-900">{{ $enrolled ? 'Confirm your authenticator' : 'Set up your authenticator app' }}</h1>
        <p class="mt-2 text-sm text-slate-600">
            MACRA accounts require a time-based one-time code. Add this account to any TOTP authenticator app (for example Aegis, Ente Auth or Google Authenticator), then enter the 6-digit code below to confirm enrolment.
        </p>

        <dl class="mt-6 space-y-3 text-sm">
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Account</dt>
                <dd class="mt-0.5 font-medium text-slate-900">{{ $email }}</dd>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Secret key</dt>
                <dd class="mt-0.5 break-all font-mono text-base tracking-wider text-slate-900">{{ $secret }}</dd>
            </div>
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Setup link</dt>
                <dd class="mt-0.5 break-all font-mono text-xs text-slate-700">{{ $otpauth }}</dd>
            </div>
        </dl>

        <div class="mt-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Scan to enrol</p>
            <div id="mfa-qr" data-otpauth="{{ $otpauth }}" class="mt-2 inline-flex min-h-48 min-w-48 items-center justify-center rounded-xl border border-slate-200 bg-white p-3 text-xs text-slate-400">
                Generating QR code…
            </div>
            <noscript><p class="mt-1 text-xs text-slate-500">Enable JavaScript for the QR code, or add the secret key manually.</p></noscript>
        </div>

        <form method="POST" action="{{ route('mfa.setup.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-sm font-medium text-slate-700">6-digit code from your app</label>
                <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-center text-lg font-mono tracking-[0.4em] focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>
            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Confirm and continue</button>
        </form>

        <div class="mt-5 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
            Demo tip: run <code class="rounded bg-white px-1.5 py-0.5">php artisan dpcris:totp {{ $email }}</code> to print the current code for this account.
        </div>
    </div>
</div>
@endsection
