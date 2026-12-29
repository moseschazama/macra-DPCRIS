@extends('layouts.public')

@section('title', 'Complaint '.$complaint->reference)

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Complaint reference</p>
                <h1 class="mt-1 font-mono text-2xl font-bold text-slate-900">{{ $complaint->reference }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ ucfirst(str_replace('_', ' ', $complaint->category)) }}
                    @if ($complaint->operator) · {{ $complaint->operator->name }} @endif
                    · Priority: {{ ucfirst($complaint->priority) }}
                </p>
            </div>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $complaint->statusEnum()->badgeClasses() }}">{{ $complaint->statusEnum()->label() }}</span>
        </div>

        <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Submitted</dt>
                <dd class="mt-0.5 text-slate-900">{{ $complaint->created_at?->format('d M Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Parcel</dt>
                <dd class="mt-0.5 text-slate-900">
                    @if ($complaint->parcel)
                        <a href="{{ route('portal.track', ['tracking_no' => $complaint->parcel->tracking_no]) }}" class="font-mono text-indigo-600 underline">{{ $complaint->parcel->tracking_no }}</a>
                    @else
                        Not linked
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Resolved</dt>
                <dd class="mt-0.5 text-slate-900">{{ $complaint->resolved_at?->format('d M Y H:i') ?? 'Pending' }}</dd>
            </div>
        </dl>

        <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-800">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Your complaint</p>
            <p class="mt-1 whitespace-pre-line">{{ $complaint->description }}</p>
        </div>

        @if ($complaint->resolution_summary)
            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Resolution</p>
                <p class="mt-1 whitespace-pre-line">{{ $complaint->resolution_summary }}</p>
            </div>
        @endif
    </div>

    <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="text-base font-semibold text-slate-900">Case timeline</h2>
        <ol class="mt-5 space-y-4">
            @foreach ($complaint->events as $event)
                <li class="relative border-l-2 border-slate-200 pl-4">
                    <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-indigo-500"></span>
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="text-sm font-semibold text-slate-900">
                            {{ ucfirst(str_replace('_', ' ', $event->type)) }}
                            <span class="font-normal text-slate-500">· {{ $event->actor_type === 'guest' ? 'You' : ($event->user?->name ?? ucfirst($event->actor_type)) }}</span>
                        </p>
                        <p class="text-xs text-slate-500">{{ $event->created_at?->format('d M Y H:i') }}</p>
                    </div>
                    @if ($event->body)
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $event->body }}</p>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>

    @if (in_array($complaint->status, ['resolved', 'closed'], true))
        <div class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
            @if ($complaint->satisfaction_rating)
                <h2 class="text-base font-semibold text-slate-900">Your feedback</h2>
                <p class="mt-2 text-sm text-slate-700">You rated this outcome {{ $complaint->satisfaction_rating }} out of 5. Thank you.</p>
                @if ($complaint->satisfaction_comment)
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-600">“{{ $complaint->satisfaction_comment }}”</p>
                @endif
            @else
                <h2 class="text-base font-semibold text-slate-900">How did we handle your complaint?</h2>
                <form method="POST" action="{{ route('portal.complaints.survey', $complaint->reference) }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label for="rating" class="block text-sm font-medium text-slate-700">Rating</label>
                        <select id="rating" name="rating" required class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="5">5 — Very satisfied</option>
                            <option value="4">4 — Satisfied</option>
                            <option value="3">3 — Neutral</option>
                            <option value="2">2 — Dissatisfied</option>
                            <option value="1">1 — Very dissatisfied</option>
                        </select>
                    </div>
                    <div>
                        <label for="comment" class="block text-sm font-medium text-slate-700">Comments <span class="text-slate-400">(optional)</span></label>
                        <textarea id="comment" name="comment" rows="3" maxlength="1000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Submit feedback</button>
                </form>
            @endif
        </div>
    @endif

    <p class="mt-6 text-center text-sm"><a href="{{ route('portal.complaints') }}" class="text-indigo-600 underline">Lodge another complaint or look up a reference</a></p>
</div>
@endsection
