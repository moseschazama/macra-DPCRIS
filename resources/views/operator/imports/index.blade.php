@extends('layouts.app')

@section('title', 'CSV imports')
@section('heading', 'CSV imports')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Bulk-import historical or batch parcels from a CSV file. Files are de-duplicated by content hash; rows are validated individually.</p>
        <a href="{{ route('operator.imports.create') }}" class="shrink-0 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">New import</a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Run</th>
                        <th class="px-4 py-3">File</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Rows</th>
                        <th class="px-4 py-3">Accepted</th>
                        <th class="px-4 py-3">Duplicates</th>
                        <th class="px-4 py-3">Rejected</th>
                        <th class="px-4 py-3">Started</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($runs as $run)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('operator.imports.show', $run) }}" class="font-semibold text-indigo-600 hover:underline">#{{ $run->id }}</a></td>
                            <td class="px-4 py-3 text-slate-700">{{ $run->original_filename }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $run->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($run->status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600') }}">{{ ucfirst($run->status) }}</span></td>
                            <td class="px-4 py-3">{{ $run->total_rows }}</td>
                            <td class="px-4 py-3">{{ $run->accepted_rows }}</td>
                            <td class="px-4 py-3">{{ $run->duplicate_rows }}</td>
                            <td class="px-4 py-3">{{ $run->rejected_rows }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $run->started_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No imports yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($runs->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $runs->links() }}</div>
        @endif
    </div>
</div>
@endsection
