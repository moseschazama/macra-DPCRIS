@extends('layouts.app')

@section('title', 'Complaints')
@section('heading', 'Complaints')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('operator.complaints.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
            <option value="">All statuses</option>
            @foreach (\App\Enums\ComplaintStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Reference</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Parcel</th>
                        <th class="px-4 py-3">Priority</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Submitted</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($complaints as $complaint)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('operator.complaints.show', $complaint) }}" class="font-mono font-semibold text-indigo-600 hover:underline">{{ $complaint->reference }}</a></td>
                            <td class="px-4 py-3">{{ ucfirst(str_replace('_', ' ', $complaint->category)) }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $complaint->parcel?->tracking_no ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs">{{ ucfirst($complaint->priority) }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $complaint->statusEnum()->badgeClasses() }}">{{ $complaint->statusEnum()->label() }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $complaint->created_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No complaints found.</td></tr>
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
