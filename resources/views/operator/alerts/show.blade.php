@extends('layouts.app')

@section('title', 'Alert detail')
@section('heading', 'Alert · '.$alert->title)

@section('content')
@php $severity = \App\Enums\AlertSeverity::tryFrom($alert->severity); @endphp
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">{{ $alert->rule_code }} · {{ $alert->type }}</p>
                    <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $alert->title }}</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Parcel
                        @if ($alert->parcel)
                            <a href="{{ route('operator.parcels.show', $alert->parcel) }}" class="font-mono font-semibold text-indigo-600 hover:underline">{{ $alert->parcel->tracking_no }}</a>
                        @else
                            —
                        @endif
                        · detected {{ $alert->first_detected_at?->format('d M Y H:i') }} · last {{ $alert->last_detected_at?->format('d M Y H:i') }} (x{{ $alert->detected_count }})
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $alert->statusEnum()->badgeClasses() }}">{{ $alert->statusEnum()->label() }}</span>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $severity?->badgeClasses() ?? 'bg-slate-100 text-slate-600' }}">{{ $severity?->label() ?? ucfirst($alert->severity) }}</span>
                </div>
            </div>

            @if (! empty($alert->explanation['reasons']))
                <h3 class="mt-6 text-sm font-semibold text-slate-900">Why this alert was raised</h3>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($alert->explanation['reasons'] as $reason)
                        <li class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-medium text-slate-900">{{ $reason['label'] ?? $reason['code'] ?? 'Factor' }}</span>
                                <span class="text-xs font-semibold text-slate-600">{{ $reason['score'] ?? 0 }}/{{ $reason['weight'] ?? 0 }}</span>
                            </div>
                            @if (! empty($reason['detail']))<p class="mt-1 text-xs text-slate-600">{{ $reason['detail'] }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            @else
                <h3 class="mt-6 text-sm font-semibold text-slate-900">Evidence</h3>
                <pre class="mt-2 overflow-x-auto rounded-lg bg-slate-900 p-3 text-[11px] leading-relaxed text-slate-200">{{ json_encode($alert->explanation, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            @endif

            @if ($alert->resolution_note)
                <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-900"><strong>Resolution:</strong> {{ $alert->resolution_note }}</div>
            @endif
            @if ($alert->override_reason)
                <div class="mt-4 rounded-lg border border-sky-200 bg-sky-50 p-3 text-sm text-sky-900"><strong>Override:</strong> {{ $alert->override_reason }}</div>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Alert history</h3>
            <ol class="mt-4 space-y-3">
                @forelse ($alert->actions as $action)
                    <li class="relative border-l-2 border-slate-200 pl-4">
                        <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-indigo-500"></span>
                        <p class="text-sm font-semibold text-slate-900">{{ ucfirst(str_replace('_', ' ', $action->action)) }} <span class="font-normal text-slate-500">· {{ $action->user?->name ?? 'System' }}</span></p>
                        <p class="text-xs text-slate-500">{{ $action->created_at?->format('d M Y H:i') }}</p>
                        @if ($action->note)<p class="mt-1 text-sm text-slate-700">{{ $action->note }}</p>@endif
                    </li>
                @empty
                    <li class="text-sm text-slate-500">No actions recorded yet.</li>
                @endforelse
            </ol>
        </section>
    </div>

    <aside class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Linked trace case</h3>
            @if ($alert->trace)
                <p class="mt-2 text-sm font-semibold text-slate-900">{{ $alert->trace->reference }} <span class="rounded-full bg-purple-100 px-2 py-0.5 text-[10px] font-semibold text-purple-800">{{ ucfirst($alert->trace->status) }}</span></p>
                <p class="mt-1 text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($alert->trace->reason, 160) }}</p>
                <p class="mt-2 text-xs text-slate-500">Respond by {{ $alert->trace->due_at?->format('d M Y H:i') ?? '—' }}</p>
                <a href="{{ route('operator.traces.index') }}" class="mt-3 inline-block text-xs font-semibold text-indigo-600 hover:underline">Open trace cases</a>
            @else
                <p class="mt-2 text-sm text-slate-500">No trace case is linked to this alert.</p>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">What to do next</h3>
            <p class="mt-2 text-sm text-slate-600">Review the evidence and the parcel timeline. If a trace case is open, respond before the deadline; MACRA officers close traces after reviewing your response and may escalate or override alerts.</p>
            <a href="{{ $alert->parcel ? route('operator.parcels.show', $alert->parcel) : '#' }}" class="mt-3 inline-block rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Open parcel</a>
        </section>
    </aside>
</div>
@endsection
