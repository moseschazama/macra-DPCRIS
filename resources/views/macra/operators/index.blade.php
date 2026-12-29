@extends('layouts.app')

@section('title', 'Operators')
@section('heading', 'Operators')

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
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3">Operator</th>
                    <th class="px-4 py-3">Code</th>
                    <th class="px-4 py-3">Parcels</th>
                    <th class="px-4 py-3">Licence</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Expires</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($operators as $row)
                    @php $operator = $row['operator']; $status = $row['status']; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3"><a href="{{ route('macra.operators.show', $operator) }}" class="font-medium text-indigo-600 hover:underline">{{ $operator->name }}</a></td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $operator->short_code }}</td>
                        <td class="px-4 py-3">{{ number_format($operator->parcels_count) }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $status['licence_no'] ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs">{{ $status['category'] ?? '—' }}</td>
                        <td class="px-4 py-3 text-xs">{{ $status['expires_at'] ?? '—' }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $statusColors[$status['status']] ?? 'bg-slate-100 text-slate-700' }}">{{ ucfirst($status['status']) }}</span></td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('macra.operators.show', $operator) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No operators found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
