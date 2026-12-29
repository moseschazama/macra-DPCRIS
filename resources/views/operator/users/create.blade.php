@extends('layouts.app')

@section('title', 'Add user')
@section('heading', 'Add user')

@section('content')
<form method="POST" action="{{ route('operator.users.store') }}" class="max-w-2xl space-y-6">
    @csrf
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-2">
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
                    @foreach ($roles as $role)
                        <option value="{{ $role }}" @selected(old('role') === $role)>{{ \App\Enums\UserRole::tryFrom($role)?->label() ?? ucfirst(str_replace('_', ' ', $role)) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Branch</span>
                <select name="branch_id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">—</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((int) old('branch_id') === $branch->id)>{{ $branch->name }} ({{ $branch->code }})</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Employee number <span class="text-slate-400">(required for agents)</span></span>
                <input name="employee_no" value="{{ old('employee_no') }}" maxlength="40" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Temporary password</span>
                <input name="password" type="password" required autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <span class="mt-1 block text-xs text-slate-500">At least 8 characters with letters and numbers. The user must change it at first sign-in.</span>
            </label>
            <label class="block text-sm"><span class="font-medium text-slate-700">Confirm password</span>
                <input name="password_confirmation" type="password" required autocomplete="new-password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
        </div>
    </section>
    <div class="flex flex-wrap gap-3">
        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Create user</button>
        <a href="{{ route('operator.users.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
    </div>
</form>
@endsection
