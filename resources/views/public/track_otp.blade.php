@extends('layouts.public')

@section('title', 'Verify your identity')

@section('content')
<div class="mx-auto max-w-lg px-4 py-10 sm:px-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600">Parcel {{ $parcel->tracking_no }}</p>
        <h1 class="mt-2 text-xl font-bold text-slate-900">Enter the verification code</h1>
        <p class="mt-2 text-sm text-slate-600">
            We sent a 6-digit code to the registered contact <strong>{{ $masked }}</strong>. Enter it below to reveal the sender and receiver details for 30 minutes.
        </p>

        @if ($demoCode)
            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                <span class="font-semibold">Demo mode:</span> the simulated SMS code is <code class="rounded bg-white px-1.5 py-0.5 font-mono text-base">{{ $demoCode }}</code>
            </div>
        @endif

        <form method="POST" action="{{ route('portal.track.verify.submit', $sessionPublicId) }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-sm font-medium text-slate-700">6-digit code</label>
                <input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-center text-lg font-mono tracking-[0.4em] focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>
            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Verify</button>
        </form>
        <p class="mt-4 text-center text-xs"><a href="{{ route('portal.track', ['tracking_no' => $parcel->tracking_no]) }}" class="text-indigo-600 underline">Back to tracking</a></p>
    </div>
</div>
@endsection
