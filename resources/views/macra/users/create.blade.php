@extends('layouts.app')

@section('title', 'Create user')
@section('heading', 'Create user')

@section('content')
@php $roleLabels = collect(config('dpcris.roles', []))->map(fn ($r) => $r['label'] ?? null)->all(); @endphp
<form method="POST" action="{{ route('macra.users.store') }}" class="max-w-3xl space-y-6">
    @csrf
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Account details</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm"><span class="font-medium text-slate-700">Full name</span>
                <input name="name" value="{{ old('name') }}" required maxlength="150" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Email</span>
                <input name="email" type="email" value="{{ old('email') }}" required maxlength="150" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Phone <span class="text-slate-400">(optional)</span></span>
                <input name="phone" value="{{ old('phone') }}" maxlength="40" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Role</span>
                <select name="role" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Select role…</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected(old('role') === $role)>{{ $roleLabels[$role] ?? ucfirst(str_replace('_', ' ', $role)) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm sm:col-span-2"><span class="font-medium text-slate-700">Operator <span class="text-slate-400">(required for operator_admin and branch_manager; leave blank for MACRA roles)</span></span>
                <select name="operator_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">None (MACRA)</option>
                    @foreach ($operators as $operator)
                        <option value="{{ $operator->id }}" @selected((int) old('operator_id') === $operator->id)>{{ $operator->name }} ({{ $operator->short_code }})</option>
                    @endforeach
                </select>
            </label>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold uppercase tracking-wider text-slate-500">Initial password</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm"><span class="font-medium text-slate-700">Password</span>
                <input name="password" type="password" required autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <span class="mt-1 block text-[11px] text-slate-500">Minimum 8 characters, with letters and numbers.</span>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Confirm password</span>
                <input name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
        </div>
        <p class="mt-3 text-xs text-slate-500">The user must change this password on first sign-in. MACRA users enrol an authenticator app (TOTP) the first time they sign in.</p>
    </section>

    <div class="flex flex-wrap gap-3">
        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Create user</button>
        <a href="{{ route('macra.users.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
    </div>
</form>
@endsection
