@extends('layouts.app')

@section('title', 'Complaint '.$complaint->reference)
@section('heading', 'Complaint '.$complaint->reference)

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">{{ ucfirst(str_replace('_', ' ', $complaint->category)) }} complaint</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        From {{ $complaint->complainant_name }} · {{ $complaint->complainant_phone }}@if ($complaint->complainant_email) · {{ $complaint->complainant_email }}@endif
                    </p>
                    <p class="mt-1 text-xs text-slate-500">
                        Submitted {{ $complaint->created_at?->format('d M Y H:i') }} · priority {{ $complaint->priority }}
                        @if ($complaint->parcel) · parcel <a href="{{ route('operator.parcels.show', $complaint->parcel) }}" class="font-mono font-semibold text-indigo-600 hover:underline">{{ $complaint->parcel->tracking_no }}</a>@endif
                    </p>
                </div>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $complaint->statusEnum()->badgeClasses() }}">{{ $complaint->statusEnum()->label() }}</span>
            </div>
            <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-800">
                <p class="whitespace-pre-line">{{ $complaint->description }}</p>
            </div>
            @if ($complaint->resolution_summary)
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Resolution</p>
                    <p class="mt-1 whitespace-pre-line">{{ $complaint->resolution_summary }}</p>
                </div>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Case timeline</h3>
            <ol class="mt-4 space-y-4">
                @foreach ($complaint->events as $event)
                    <li class="relative border-l-2 border-slate-200 pl-4">
                        <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-indigo-500"></span>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-900">{{ ucfirst(str_replace('_', ' ', $event->type)) }} <span class="font-normal text-slate-500">· {{ $event->user?->name ?? ucfirst($event->actor_type) }}</span></p>
                            <p class="text-xs text-slate-500">{{ $event->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        @if ($event->body)<p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $event->body }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>

    <aside class="space-y-6">
        @if (auth()->user()->hasPermission('complaints.respond'))
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Respond to complainant</h3>
                <form method="POST" action="{{ route('operator.complaints.respond', $complaint) }}" class="mt-3 space-y-3">
                    @csrf
                    <textarea name="body" rows="4" required maxlength="3000" placeholder="Share an update or resolution…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Send response</button>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Update status</h3>
                <form method="POST" action="{{ route('operator.complaints.status', $complaint) }}" class="mt-3 space-y-3">
                    @csrf
                    <select name="status" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($complaint->status === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <textarea name="note" rows="2" maxlength="1000" placeholder="Internal/status note (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Update status</button>
                </form>
            </section>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Evidence files</h3>
            @forelse ($complaint->evidenceFiles as $file)
                <div class="mt-2">
                    <a href="{{ route('operator.complaints.evidence.download', $file) }}" class="text-sm font-medium text-indigo-600 hover:underline">{{ $file->original_name ?: 'File #'.$file->id }}</a>
                    <p class="text-xs text-slate-500">{{ $file->mime }} · {{ number_format($file->size_bytes / 1024, 1) }} KB · SHA-256 {{ substr($file->sha256, 0, 16) }}…</p>
                </div>
            @empty
                <p class="mt-2 text-sm text-slate-500">No evidence files attached. Complainants can supply evidence to MACRA directly quoting the reference.</p>
            @endforelse
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Satisfaction survey</h3>
            @if ($complaint->satisfaction_rating)
                <p class="mt-2 text-sm text-slate-700">Rated {{ $complaint->satisfaction_rating }}/5 by the complainant.</p>
                @if ($complaint->satisfaction_comment)<p class="mt-1 text-sm text-slate-600">“{{ $complaint->satisfaction_comment }}”</p>@endif
            @else
                <p class="mt-2 text-sm text-slate-500">Not yet rated. The complainant is invited to complete a short survey once the case is resolved or closed.</p>
            @endif
        </section>
    </aside>
</div>
@endsection
