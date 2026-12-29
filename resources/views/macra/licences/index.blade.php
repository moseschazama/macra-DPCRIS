@extends('layouts.app')

@section('title', 'Licences')
@section('heading', 'Licences')

@section('content')
@php
    $statusColors = [
        'valid' => 'bg-emerald-100 text-emerald-800',
        'expired' => 'bg-rose-100 text-rose-800',
        'missing' => 'bg-slate-100 text-slate-700',
        'suspended' => 'bg-amber-100 text-amber-800',
        'invalid' => 'bg-rose-100 text-rose-800',
    ];
@endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Records pulled from the simulated MACRA licensing registry. The source is labelled <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">mock_macra</code> throughout the demo.</p>
        @if (auth()->user()->hasPermission('licensing.manage'))
            <form method="POST" action="{{ route('macra.licences.sync') }}">
                @csrf
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Sync all from registry</button>
            </form>
        @endif
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Operator</th>
                        <th class="px-4 py-3">Licence no</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Registry status</th>
                        <th class="px-4 py-3">Issued</th>
                        <th class="px-4 py-3">Expires</th>
                        <th class="px-4 py-3">Derived status</th>
                        <th class="px-4 py-3">Last synced</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($licences as $licence)
                        @php $derived = $statuses[$licence->id] ?? null; @endphp
                        <tr>
                            <td class="px-4 py-3"><a href="{{ route('macra.operators.show', $licence->operator_id) }}" class="font-medium text-indigo-600 hover:underline">{{ $licence->operator?->name ?? 'Operator #'.$licence->operator_id }}</a></td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $licence->licence_no }}</td>
                            <td class="px-4 py-3 text-xs">{{ $licence->category ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ ucfirst($licence->status) }}</td>
                            <td class="px-4 py-3 text-xs">{{ $licence->issued_at?->toDateString() ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ $licence->expires_at?->toDateString() ?? '—' }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $statusColors[$derived['status'] ?? ''] ?? 'bg-slate-100 text-slate-700' }}">{{ ucfirst($derived['status'] ?? 'unknown') }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $licence->last_synced_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No licence records yet. Use "Sync all from registry".</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($licences->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $licences->links() }}</div>
        @endif
    </div>
</div>
@endsection
