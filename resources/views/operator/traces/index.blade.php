@extends('layouts.app')

@section('title', 'Traces')
@section('heading', 'Trace cases')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('operator.traces.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
            <option value="">All statuses</option>
            @foreach (['open' => 'Open', 'responded' => 'Responded', 'escalated' => 'Escalated', 'closed' => 'Closed', 'cancelled' => 'Cancelled'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
    </form>

    <div class="space-y-4">
        @forelse ($traces as $trace)
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-slate-900">{{ $trace->reference }}
                            <span class="ml-1 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $trace->status === 'escalated' ? 'bg-purple-100 text-purple-800' : ($trace->status === 'closed' ? 'bg-slate-100 text-slate-600' : 'bg-sky-100 text-sky-800') }}">{{ ucfirst($trace->status) }}</span>
                        </p>
                        <p class="mt-1 text-sm text-slate-700">{{ $trace->reason }}</p>
                        <p class="mt-1 text-xs text-slate-500">
                            Parcel
                            @if ($trace->parcel)
                                <a href="{{ route('operator.parcels.show', $trace->parcel) }}" class="font-mono font-semibold text-indigo-600 hover:underline">{{ $trace->parcel->tracking_no }}</a>
                            @endif
                            · opened {{ $trace->opened_at?->format('d M Y H:i') }} · response due {{ $trace->due_at?->format('d M Y H:i') ?? '—' }}
                            @if ($trace->alert) · alert: {{ $trace->alert->rule_code }} @endif
                        </p>
                    </div>
                </div>

                @if ($trace->operator_response)
                    <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Your response · {{ $trace->responded_at?->format('d M Y H:i') }}</p>
                        <p class="mt-1 whitespace-pre-line">{{ $trace->operator_response }}</p>
                    </div>
                @endif

                @if ($trace->outcome)
                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-800">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Outcome · closed {{ $trace->closed_at?->format('d M Y H:i') }}</p>
                        <p class="mt-1 whitespace-pre-line">{{ $trace->outcome }}</p>
                    </div>
                @endif

                @if ($trace->isOpen())
                    <form method="POST" action="{{ route('operator.traces.respond', $trace) }}" class="mt-4 space-y-2">
                        @csrf
                        <label for="response-{{ $trace->id }}" class="block text-xs font-semibold uppercase tracking-wider text-slate-500">Respond to MACRA</label>
                        <textarea id="response-{{ $trace->id }}" name="response" rows="3" required maxlength="2000" placeholder="Explain what happened and what action has been taken…"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200"></textarea>
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">Submit response</button>
                    </form>
                @endif
            </section>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No trace cases found.</div>
        @endforelse
    </div>

    @if ($traces->hasPages())
        {{ $traces->links() }}
    @endif
</div>
@endsection
