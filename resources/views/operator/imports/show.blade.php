@extends('layouts.app')

@section('title', 'Import #'.$importRun->id)
@section('heading', 'Import run #'.$importRun->id)

@section('content')
<div class="max-w-5xl space-y-6">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900">{{ $importRun->original_filename }}</h2>
                <p class="mt-1 text-xs text-slate-500">Type {{ $importRun->type }} · profile {{ $importRun->mapping_profile ?? 'default' }} · hash <span class="font-mono">{{ \Illuminate\Support\Str::limit($importRun->file_hash, 16) }}</span> · started {{ $importRun->started_at?->format('d M Y H:i') }} · finished {{ $importRun->finished_at?->format('d M Y H:i') ?? '—' }}</p>
            </div>
            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $importRun->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : ($importRun->status === 'failed' ? 'bg-rose-100 text-rose-800' : 'bg-slate-100 text-slate-600') }}">{{ ucfirst($importRun->status) }}</span>
        </div>
        <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3"><dt class="text-xs uppercase tracking-wider text-slate-500">Total rows</dt><dd class="mt-1 text-2xl font-bold text-slate-900">{{ $importRun->total_rows }}</dd></div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3"><dt class="text-xs uppercase tracking-wider text-emerald-700">Accepted</dt><dd class="mt-1 text-2xl font-bold text-emerald-800">{{ $importRun->accepted_rows }}</dd></div>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3"><dt class="text-xs uppercase tracking-wider text-amber-700">Duplicates</dt><dd class="mt-1 text-2xl font-bold text-amber-800">{{ $importRun->duplicate_rows }}</dd></div>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-3"><dt class="text-xs uppercase tracking-wider text-rose-700">Rejected</dt><dd class="mt-1 text-2xl font-bold text-rose-800">{{ $importRun->rejected_rows }}</dd></div>
        </dl>
        <div class="mt-4 flex gap-3">
            <a href="{{ route('operator.imports.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Import another file</a>
            <a href="{{ route('operator.parcels.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">View parcels</a>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h3 class="text-sm font-semibold text-slate-900">Row errors</h3>
        @if (! empty($importRun->errors))
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr><th class="px-3 py-2">Row</th><th class="px-3 py-2">Problem</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($importRun->errors as $error)
                            <tr>
                                <td class="px-3 py-2 font-mono text-xs">{{ $error['row'] ?? '—' }}</td>
                                <td class="px-3 py-2 text-rose-800">{{ implode('; ', (array) ($error['errors'] ?? [])) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mt-2 text-sm text-slate-500">No row errors. Every row was either accepted or recognised as a duplicate.</p>
        @endif
    </section>

    @if (! empty($importRun->mapping))
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Column mapping used</h3>
            <dl class="mt-3 grid gap-2 text-xs sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($importRun->mapping as $target => $column)
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2"><dt class="font-semibold text-slate-700">{{ $target }}</dt><dd class="font-mono text-slate-500">← {{ $column }}</dd></div>
                @endforeach
            </dl>
        </section>
    @endif
</div>
@endsection
