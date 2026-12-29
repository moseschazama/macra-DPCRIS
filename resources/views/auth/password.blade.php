@extends('layouts.public')

@section('title', 'Change password')

@section('content')
<div class="mx-auto max-w-md px-4 py-12 sm:px-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-xl font-bold text-slate-900">Change password</h1>
        @if ($mustChange)
            <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">You must choose a new password before continuing.</p>
        @else
            <p class="mt-1 text-sm text-slate-600">Signed in as {{ auth()->user()->email }}.</p>
        @endif
        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="current_password" class="block text-sm font-medium text-slate-700">Current password</label>
                <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-slate-700">New password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>
            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Update password</button>
        </form>
        <p class="mt-4 text-center text-xs"><a href="{{ route('dashboard') }}" class="text-indigo-600 underline">Back to dashboard</a></p>
    </div>
</div>
@endsection
