@extends('layouts.public')

@section('title', 'Staff sign in')

@section('content')
<div class="mx-auto grid max-w-5xl gap-8 px-4 py-12 sm:px-6 lg:grid-cols-[1fr_1fr]">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Staff sign in</h1>
        <p class="mt-1 text-sm text-slate-600">For MACRA officers, operator staff and field agents.</p>
        <form method="POST" action="{{ route('login.submit') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300"> Keep me signed in
            </label>
            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Sign in</button>
        </form>
        <p class="mt-4 text-xs text-slate-500">MACRA accounts are asked for a 6-digit authenticator code after the password step.</p>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-slate-900 p-6 text-slate-200 sm:p-8">
        <h2 class="text-sm font-semibold uppercase tracking-widest text-indigo-300">Demo accounts</h2>
        <p class="mt-2 text-xs text-slate-400">Password for every account: <code class="rounded bg-slate-800 px-1.5 py-0.5 text-slate-200">{{ config('dpcris.demo.password') }}</code></p>
        <ul class="mt-4 space-y-3 text-sm">
            @foreach (config('dpcris.demo.accounts') as $account)
                <li class="rounded-lg border border-white/10 bg-white/5 p-3">
                    <p class="font-mono text-[13px] text-white">{{ $account['email'] }}</p>
                    <p class="text-xs text-slate-300">{{ $account['role'] }}</p>
                    <p class="text-[11px] text-slate-400">{{ $account['note'] }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</div>
@endsection
