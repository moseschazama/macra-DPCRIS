@extends('layouts.app')

@section('title', 'Traces')
@section('heading', 'Trace cases')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('macra.traces.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">All statuses</option>
            @foreach (['open' => 'Open', 'responded' => 'Responded', 'escalated' => 'Escalated', 'closed' => 'Closed', 'cancelled' => 'Cancelled'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="operator_id" class="rounded-lg border border-slate-300 px-2.5 py-2">
            <option value="">All operators</option>
            @foreach ($operators as $operator)
                <option value="{{ $operator->id }}" @selected((string) request('operator_id') === (string) $operator->id)>{{ $operator->name }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
        <a href="{{ route('macra.traces.index') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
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
                            {{ $trace->operator?->name }} · parcel
                            @if ($trace->parcel)
                                <a href="{{ route('macra.parcels.show', $trace->parcel) }}" class="font-mono font-semibold text-indigo-600 hover:underline">{{ $trace->parcel->tracking_no }}</a>
                            @else
                                —
                            @endif
                            · opened {{ $trace->opened_at?->format('d M Y H:i') }} · response due {{ $trace->due_at?->format('d M Y H:i') ?? '—' }}
                            @if ($trace->alert) · alert <a href="{{ route('macra.alerts.show', $trace->alert) }}" class="font-semibold text-indigo-600 hover:underline">{{ $trace->alert->rule_code }}</a>@endif
                            @if ($trace->closed_at) · closed {{ $trace->closed_at->format('d M Y H:i') }}@endif
                        </p>
                    </div>
                </div>

                @if ($trace->operator_response)
                    <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900">
                        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Operator response · {{ $trace->responded_at?->format('d M Y H:i') }}</p>
                        <p class="mt-1 whitespace-pre-line">{{ $trace->operator_response }}</p>
                    </div>
                @endif

                @if ($trace->outcome)
                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-800">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Outcome</p>
                        <p class="mt-1 whitespace-pre-line">{{ $trace->outcome }}</p>
                    </div>
                @endif

                @if ($trace->isOpen() && auth()->user()->hasPermission('traces.manage'))
                    <form method="POST" action="{{ route('macra.traces.close', $trace) }}" class="mt-4 grid gap-2 sm:grid-cols-[1fr_2fr_auto]">
                        @csrf
                        <input name="outcome" required maxlength="100" value="{{ old('outcome') }}" placeholder="Outcome (e.g. resolved, no breach)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input name="note" maxlength="1000" value="{{ old('note') }}" placeholder="Closing note (optional)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Close trace</button>
                    </form>
                @endif
            </section>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No trace cases found.</div>
        @endforelse
    </div>

    @if ($traces->hasPages())
        <div>{{ $traces->links() }}</div>
    @endif
</div>
@endsection
