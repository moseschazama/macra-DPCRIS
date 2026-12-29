@extends('layouts.app')

@section('title', 'Users')
@section('heading', 'Users')

@section('content')
@php $roleLabels = collect(config('dpcris.roles', []))->map(fn ($r) => $r['label'] ?? null)->all(); @endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('macra.users.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
            <select name="role" class="rounded-lg border border-slate-300 px-2.5 py-2">
                <option value="">All roles</option>
                @foreach ($roleLabels as $name => $label)
                    <option value="{{ $name }}" @selected($role === $name)>{{ $label ?? $name }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
            <a href="{{ route('macra.users.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </form>
        @if (auth()->user()->hasPermission('users.manage'))
            <a href="{{ route('macra.users.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Create user</a>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Phone</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Operator</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">MFA / password</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $user->name }}</td>
                            <td class="px-4 py-3 text-xs">{{ $user->email }}</td>
                            <td class="px-4 py-3 text-xs">{{ $user->phone ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $user->primaryRole()?->label() ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $user->operator?->name ?? '—' }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $user->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst($user->status) }}</span></td>
                            <td class="px-4 py-3 text-[11px] text-slate-500">
                                @if ($user->isMacra()) TOTP {{ $user->mfa_confirmed_at ? 'enrolled' : 'not enrolled' }} · @endif
                                {{ $user->must_change_password ? 'must change password' : 'password set' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No users match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $users->links() }}</div>
        @endif
    </div>
</div>
@endsection
