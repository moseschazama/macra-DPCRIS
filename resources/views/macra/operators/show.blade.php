@extends('layouts.app')

@section('title', $operator->name)
@section('heading', $operator->name)

@section('content')
@php
    $valid = (bool) $summary['licence_valid'];
    $statusColors = [
        'valid' => 'bg-emerald-100 text-emerald-800',
        'expired' => 'bg-rose-100 text-rose-800',
        'missing' => 'bg-slate-100 text-slate-700',
        'suspended' => 'bg-amber-100 text-amber-800',
        'invalid' => 'bg-rose-100 text-rose-800',
    ];
@endphp
<div class="space-y-6">
    <section class="rounded-2xl border {{ $valid ? 'border-slate-200 bg-white' : 'border-rose-200 bg-rose-50' }} p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">{{ ucfirst(str_replace('_', ' ', $operator->operator_type ?? 'operator')) }} · {{ $operator->short_code }}</p>
                <h2 class="mt-1 text-2xl font-bold text-slate-900">{{ $operator->name }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $operator->contact_email ?? 'No contact email' }} @if ($operator->contact_phone) · {{ $operator->contact_phone }} @endif</p>
                <p class="mt-2 text-sm text-slate-700">Licence: <span class="font-mono">{{ $licenceStatus['licence_no'] ?? 'None synced' }}</span> · {{ $licenceStatus['category'] ?? '—' }} · expires {{ $licenceStatus['expires_at'] ?? '—' }}</p>
            </div>
            <div class="flex flex-col items-end gap-2">
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusColors[$licenceStatus['status']] ?? 'bg-slate-100 text-slate-700' }}">Licence {{ $licenceStatus['status'] }}</span>
                @if (auth()->user()->hasPermission('licensing.manage'))
                    <form method="POST" action="{{ route('macra.operators.sync-licence', $operator) }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Sync licence now</button>
                    </form>
                @endif
            </div>
        </div>
    </section>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total parcels</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ number_format($summary['total_parcels']) }}</p><p class="mt-1 text-xs text-slate-500">{{ number_format($summary['active_parcels']) }} active · {{ number_format($summary['delivered_parcels']) }} collected</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">On-time rate</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ $summary['on_time_rate'] !== null ? $summary['on_time_rate'].'%' : '—' }}</p><p class="mt-1 text-xs text-slate-500">{{ $summary['delivered_on_time'] }} on time · {{ $summary['delivered_late'] }} late</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delayed / at risk</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ $summary['delayed_parcels'] }} <span class="text-base text-amber-600">/ {{ $summary['at_risk_parcels'] }}</span></p><p class="mt-1 text-xs text-slate-500">avg risk {{ $summary['avg_risk_score'] ?? '—' }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open alerts</p><p class="mt-1 text-3xl font-bold text-slate-900">{{ $summary['open_alerts'] }}</p><p class="mt-1 text-xs text-slate-500">{{ $summary['high_alerts'] }} high/critical · {{ $summary['open_traces'] }} trace(s)</p></div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Charges applied</p><p class="mt-1 text-xl font-bold text-slate-900">MWK {{ number_format($summary['revenue_applied_mwk'], 0) }}</p><p class="mt-1 text-xs text-slate-500">expected MWK {{ number_format($summary['revenue_expected_mwk'], 0) }} · {{ $summary['tariff_mismatch_count'] }} mismatch(es)</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open complaints</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['open_complaints'] }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Users</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $users->count() }}</p></div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Field agents</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $agents->count() }}</p></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4"><h3 class="text-sm font-semibold text-slate-900">Licence history (simulated registry)</h3></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr><th class="px-4 py-2.5">Licence</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5">Expires</th><th class="px-4 py-2.5">Synced</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($licences as $licence)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-xs">{{ $licence->licence_no }}</td>
                                <td class="px-4 py-2.5 text-xs">{{ ucfirst($licence->status) }}</td>
                                <td class="px-4 py-2.5 text-xs">{{ $licence->expires_at?->toDateString() ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-500">{{ $licence->last_synced_at?->format('d M Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">No licence records synced.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-5 py-4"><h3 class="text-sm font-semibold text-slate-900">Users and agents</h3></div>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($users as $user)
                    <li class="flex items-center justify-between gap-3 px-5 py-2.5">
                        <div><p class="font-medium text-slate-900">{{ $user->name }}</p><p class="text-xs text-slate-500">{{ $user->email }} · {{ $user->primaryRole()?->label() ?? '—' }}</p></div>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $user->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst($user->status) }}</span>
                    </li>
                @endforeach
                @foreach ($agents as $agent)
                    <li class="flex items-center justify-between gap-3 bg-slate-50/60 px-5 py-2.5">
                        <div><p class="font-medium text-slate-900">{{ $agent->user?->name ?? 'Agent #'.$agent->id }} <span class="font-normal text-slate-500">· {{ $agent->employee_no }}</span></p><p class="text-xs text-slate-500">Field agent · {{ $agent->branch?->name ?? 'No branch' }}</p></div>
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $agent->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst($agent->status) }}</span>
                    </li>
                @endforeach
                @if ($users->isEmpty() && $agents->isEmpty())
                    <li class="px-5 py-6 text-sm text-slate-500">No users or agents are linked to this operator.</li>
                @endif
            </ul>
        </section>
    </div>
</div>
@endsection
