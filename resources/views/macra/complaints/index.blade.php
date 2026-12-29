@extends('layouts.app')

@section('title', 'Complaints')
@section('heading', 'Complaints')

@section('content')
@php
    $categories = ['delay' => 'Delay', 'lost' => 'Lost', 'damaged' => 'Damaged', 'overcharge' => 'Overcharge', 'conduct' => 'Conduct', 'licence' => 'Licence', 'other' => 'Other'];
@endphp
<div class="space-y-5">
    <form method="GET" action="{{ route('macra.complaints.index') }}" class="grid gap-2 rounded-2xl border border-slate-200 bg-white p-4 text-sm shadow-sm sm:grid-cols-2 lg:grid-cols-6">
        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">Any status</option>
            @foreach (\App\Enums\ComplaintStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="category" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">Any category</option>
            @foreach ($categories as $value => $label)
                <option value="{{ $value }}" @selected(request('category') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="operator_id" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">All operators</option>
            @foreach ($operators as $operator)
                <option value="{{ $operator->id }}" @selected((string) request('operator_id') === (string) $operator->id)>{{ $operator->name }}</option>
            @endforeach
        </select>
        <div class="flex gap-2 lg:col-span-3">
            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
            <a href="{{ route('macra.complaints.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Reference</th>
                        <th class="px-4 py-3">Complainant</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Operator</th>
                        <th class="px-4 py-3">Priority</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Submitted</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($complaints as $complaint)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('macra.complaints.show', $complaint) }}" class="font-mono text-xs font-semibold text-indigo-600 hover:underline">{{ $complaint->reference }}</a></td>
                            <td class="px-4 py-3"><p class="font-medium text-slate-900">{{ $complaint->complainant_name }}</p><p class="text-xs text-slate-500">{{ $complaint->complainant_phone }}</p></td>
                            <td class="px-4 py-3 text-xs">{{ ucfirst(str_replace('_', ' ', $complaint->category)) }}</td>
                            <td class="px-4 py-3 text-xs">{{ $complaint->operator?->name ?? '—' }}@if ($complaint->parcel) <span class="block font-mono text-[11px] text-slate-500">{{ $complaint->parcel->tracking_no }}</span>@endif</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $complaint->priority === 'urgent' ? 'bg-rose-100 text-rose-800' : ($complaint->priority === 'high' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">{{ ucfirst($complaint->priority) }}</span></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $complaint->statusEnum()->badgeClasses() }}">{{ $complaint->statusEnum()->label() }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $complaint->created_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('macra.complaints.show', $complaint) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Review</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No complaints match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($complaints->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $complaints->links() }}</div>
        @endif
    </div>
</div>
@endsection
