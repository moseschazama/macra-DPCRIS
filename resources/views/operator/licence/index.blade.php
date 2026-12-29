@extends('layouts.app')

@section('title', 'Licence')
@section('heading', 'Licence status')

@section('content')
@php
    $valid = (bool) $status['valid'];
    $statusColors = [
        'valid' => 'bg-emerald-100 text-emerald-800',
        'expired' => 'bg-rose-100 text-rose-800',
        'missing' => 'bg-slate-100 text-slate-700',
        'suspended' => 'bg-amber-100 text-amber-800',
        'invalid' => 'bg-rose-100 text-rose-800',
    ];
@endphp
<div class="max-w-4xl space-y-6">
    <section class="rounded-2xl border {{ $valid ? 'border-emerald-200 bg-emerald-50' : 'border-rose-200 bg-rose-50' }} p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] {{ $valid ? 'text-emerald-700' : 'text-rose-700' }}">Current licence position</p>
                <h2 class="mt-1 text-2xl font-bold text-slate-900">{{ $status['licence_no'] ?? 'No licence synced' }}</h2>
                <p class="mt-1 text-sm text-slate-700">{{ $operator->name }} · source {{ $status['source'] === 'mock_macra' ? 'simulated MACRA registry (mock)' : ($status['source'] ?? '—') }}</p>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $statusColors[$status['status']] ?? 'bg-slate-100 text-slate-700' }}">{{ ucfirst($status['status']) }}</span>
        </div>
        <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-3">
            <div><dt class="text-xs uppercase tracking-wider text-slate-500">Category</dt><dd class="mt-0.5 font-medium">{{ $status['category'] ?? '—' }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wider text-slate-500">Issued</dt><dd class="mt-0.5 font-medium">{{ $status['issued_at'] ?? '—' }}</dd></div>
            <div><dt class="text-xs uppercase tracking-wider text-slate-500">Expires</dt><dd class="mt-0.5 font-medium">{{ $status['expires_at'] ?? '—' }}</dd></div>
        </dl>
        @if (! $valid)
            <p class="mt-4 text-sm {{ $valid ? '' : 'text-rose-900' }}">Your licence is not valid at this time. New parcel registrations, especially cross-border services, may be rejected and compliance alerts will be raised on MACRA's side. Contact MACRA licensing to renew.</p>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">Licence records synced for your operator</h3>
            <p class="mt-1 text-xs text-slate-500">MACRA syncs these records from the licensing registry. Each registration stores a snapshot of the licence in force at that moment.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Licence no</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Expires</th>
                        <th class="px-4 py-3">Last synced</th>
                        <th class="px-4 py-3">Hash</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($licences as $licence)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $licence->licence_no }}</td>
                            <td class="px-4 py-3">{{ $licence->category ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ ucfirst($licence->status) }}</td>
                            <td class="px-4 py-3 text-xs">{{ $licence->expires_at?->toDateString() ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $licence->last_synced_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500">{{ \Illuminate\Support\Str::limit($licence->raw_payload_hash, 16) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No licence record has been synced yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
