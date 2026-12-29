@extends('layouts.public')

@section('title', 'Two-factor verification')

@section('content')
<div class="mx-auto max-w-md px-4 py-12 sm:px-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600">Step 2 of 2</p>
        <h1 class="mt-2 text-xl font-bold text-slate-900">Enter your authenticator code</h1>
        <p class="mt-2 text-sm text-slate-600">Signed in as <strong>{{ $email }}</strong>. Open your authenticator app and enter the current 6-digit code for DPCRIS.</p>
        <form method="POST" action="{{ route('mfa.challenge.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-sm font-medium text-slate-700">Authenticator code</label>
                <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-center text-lg font-mono tracking-[0.4em] focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>
            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Verify and continue</button>
        </form>
        <div class="mt-5 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
            Demo tip: run <code class="rounded bg-white px-1.5 py-0.5">php artisan dpcris:totp {{ $email }}</code> in the project terminal to print the current code for this account.
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
            @csrf
            <button type="submit" class="text-xs font-medium text-slate-500 underline hover:text-slate-800">Cancel and sign out</button>
        </form>
    </div>
</div>
@endsection
