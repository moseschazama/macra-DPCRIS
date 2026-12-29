@extends('layouts.public')

@section('title', 'Parcel assistant')

@section('content')
<div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600">Rule-based assistant</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">Ask about your parcel</h1>
        <p class="mt-2 text-sm text-slate-600">
            Enter a tracking number and a question. Answers are generated from the parcel's recorded status, events and commitment time only — the assistant does not invent facts. English and Chichewa are supported.
        </p>

        <form method="POST" action="{{ route('portal.chat.send') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="tracking_no" class="block text-sm font-medium text-slate-700">Tracking number</label>
                <input id="tracking_no" name="tracking_no" value="{{ old('tracking_no', $trackingNo) }}" required placeholder="DP-2026-000001"
                       class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm uppercase tracking-wide focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            </div>
            <div>
                <label for="message" class="block text-sm font-medium text-slate-700">Your question</label>
                <textarea id="message" name="message" rows="3" required maxlength="500" placeholder="Where is my parcel?"
                          class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">{{ old('message', $message) }}</textarea>
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Ask</button>
        </form>

        @if ($answer)
            <div class="mt-8 space-y-4 border-t border-slate-100 pt-6">
                <div class="ml-auto max-w-[85%] rounded-2xl rounded-br-sm bg-indigo-600 px-4 py-3 text-sm text-white">
                    {{ $message }}
                </div>
                <div class="max-w-[90%] rounded-2xl rounded-bl-sm bg-slate-100 px-4 py-3 text-sm text-slate-800">
                    {!! nl2br(e($answer['reply'] ?? '')) !!}
                    @if (! empty($answer['reason']))
                        <p class="mt-3 border-t border-slate-200 pt-2 text-xs text-slate-500">{{ $answer['reason'] }}</p>
                    @endif
                </div>
                @if (! empty($answer['escalate']))
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        This question needs a human. You can
                        <a href="{{ route('portal.complaints', ['tracking_no' => $trackingNo]) }}" class="font-semibold underline">lodge a complaint</a>
                        and a MACRA officer or the operator will respond through the case workflow.
                    </div>
                @endif
                @if ($parcel)
                    <p class="text-xs text-slate-500">
                        Grounded on parcel {{ $parcel->tracking_no }} · current status: {{ $parcel->statusEnum()->label() }} ·
                        <a href="{{ route('portal.track', ['tracking_no' => $parcel->tracking_no]) }}" class="text-indigo-600 underline">view full tracking</a>
                    </p>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
