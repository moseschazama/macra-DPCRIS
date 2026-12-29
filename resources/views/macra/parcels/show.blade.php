@extends('layouts.app')

@section('title', $parcel->tracking_no)
@section('heading', 'Parcel '.$parcel->tracking_no)

@section('content')
@php
    $latestAssessment = $parcel->assessments->first();
    $latestEvaluation = $parcel->evaluations->first();
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div>
            <p class="font-mono text-2xl font-bold text-slate-900">{{ $parcel->tracking_no }}</p>
            <p class="mt-1 text-sm text-slate-600">
                <a href="{{ route('macra.operators.show', $parcel->operator_id) }}" class="font-semibold text-indigo-600 hover:underline">{{ $parcel->operator?->name }}</a>
                · {{ $parcel->branch?->name ?? 'Head office' }} · {{ ucfirst(str_replace('_', ' ', $parcel->service_type ?? 'standard')) }} · {{ $parcel->originDistrict?->name }} → {{ $parcel->destinationDistrict?->name }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Registered {{ $parcel->registered_at?->format('d M Y H:i') }} · source {{ $parcel->source }} · regulator access is recorded in the audit trail</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $parcel->statusEnum()->badgeClasses() }}">{{ $parcel->statusEnum()->label() }}</span>
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $parcel->serviceStateEnum()->badgeClasses() }}">Standard: {{ $parcel->serviceStateEnum()->label() }}</span>
            @if ($parcel->risk_band)
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ in_array($parcel->risk_band, ['critical', 'high'], true) ? 'bg-rose-100 text-rose-800' : ($parcel->risk_band === 'elevated' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">Risk {{ $parcel->risk_score }} · {{ $parcel->risk_band }}</span>
            @endif
            @if ($parcel->tariff_mismatch)
                <span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-800">Tariff mismatch</span>
            @endif
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold text-slate-900">Parcel details</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div><dt class="text-xs uppercase tracking-wider text-slate-500">Sender</dt><dd class="mt-0.5 font-medium">{{ $parcel->sender_name }}</dd><dd class="text-slate-600">{{ $parcel->sender_phone }}@if ($parcel->sender_email)<br>{{ $parcel->sender_email }}@endif</dd></div>
                <div><dt class="text-xs uppercase tracking-wider text-slate-500">Receiver</dt><dd class="mt-0.5 font-medium">{{ $parcel->receiver_name }}</dd><dd class="text-slate-600">{{ $parcel->receiver_phone }}@if ($parcel->receiver_email)<br>{{ $parcel->receiver_email }}@endif</dd></div>
                <div><dt class="text-xs uppercase tracking-wider text-slate-500">Weight</dt><dd class="mt-0.5 font-medium">{{ $parcel->weight_kg }} kg</dd><dd class="text-slate-600">{{ $parcel->weightBand?->label }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wider text-slate-500">Charges</dt><dd class="mt-0.5 font-medium">Applied MWK {{ number_format((float) $parcel->applied_tariff_mwk, 2) }}</dd><dd class="text-slate-600">Approved MWK {{ $parcel->expected_tariff_mwk !== null ? number_format((float) $parcel->expected_tariff_mwk, 2) : '—' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wider text-slate-500">Tariff on record</dt><dd class="mt-0.5 font-medium">{{ $parcel->tariff ? 'MWK '.number_format((float) $parcel->tariff->amount_mwk, 2) : '—' }}</dd><dd class="text-slate-600">{{ $parcel->tariff?->approval_ref ? 'Ref '.$parcel->tariff->approval_ref : '' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wider text-slate-500">Registered by</dt><dd class="mt-0.5 font-medium">{{ $parcel->createdByUser?->name ?? $parcel->registeredByAgent?->user?->name ?? 'System' }}</dd><dd class="text-slate-600">{{ $parcel->registeredByAgent?->employee_no ? 'Agent '.$parcel->registeredByAgent->employee_no : '' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wider text-slate-500">Commitment due</dt><dd class="mt-0.5 font-medium">{{ $parcel->commitment_due_at?->format('d M Y H:i') ?? '—' }}</dd><dd class="text-slate-600">Basis: {{ $parcel->commitment_basis_at?->format('d M Y H:i') ?? '—' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wider text-slate-500">Collected / delivered</dt><dd class="mt-0.5 font-medium">{{ $parcel->delivered_at?->format('d M Y H:i') ?? 'Not yet' }}</dd></div>
                <div><dt class="text-xs uppercase tracking-wider text-slate-500">Last event</dt><dd class="mt-0.5 font-medium">{{ $parcel->lastEvent ? \App\Support\ParcelEventLabel::for($parcel->lastEvent->type) : '—' }}</dd><dd class="text-slate-600">{{ $parcel->lastEvent?->occurred_at?->format('d M Y H:i') }}</dd></div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Licence snapshot at registration</h2>
            @if ($parcel->licenceSnapshot)
                @php $snap = $parcel->licenceSnapshot; @endphp
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="text-xs uppercase tracking-wider text-slate-500">Licence</dt><dd class="font-mono font-medium">{{ $snap->licence_no }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wider text-slate-500">Category</dt><dd>{{ $snap->category ?? '—' }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wider text-slate-500">Status</dt><dd>{{ ucfirst($snap->status) }} ({{ $snap->source }})</dd></div>
                    <div><dt class="text-xs uppercase tracking-wider text-slate-500">Valid until</dt><dd>{{ $snap->expires_at?->toDateString() ?? '—' }}</dd></div>
                </dl>
            @else
                <p class="mt-3 text-sm text-slate-500">No licence snapshot was captured.</p>
            @endif
            @if ($parcel->revenueRecord)
                <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Revenue record</p>
                    <p class="mt-1">Applied MWK {{ number_format((float) $parcel->revenueRecord->applied_amount_mwk, 2) }} · expected MWK {{ number_format((float) $parcel->revenueRecord->expected_amount_mwk, 2) }}</p>
                </div>
            @endif
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Delay risk explanation</h2>
            @if ($latestAssessment)
                <p class="mt-1 text-xs text-slate-500">Score {{ $latestAssessment->score }}/100 · band {{ $latestAssessment->band }} · rule version {{ $latestAssessment->rule_version }} · evaluated {{ $latestAssessment->evaluated_at?->diffForHumans() }}</p>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($latestAssessment->reasons as $reason)
                        <li class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                            <div class="flex items-center justify-between gap-2"><span class="font-medium text-slate-900">{{ $reason['label'] ?? $reason['code'] ?? 'Factor' }}</span><span class="text-xs font-semibold text-slate-600">{{ $reason['score'] ?? 0 }}/{{ $reason['weight'] ?? 0 }}</span></div>
                            @if (! empty($reason['detail']))<p class="mt-1 text-xs text-slate-600">{{ $reason['detail'] }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-3 text-sm text-slate-500">No risk assessment computed yet.</p>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Service standard evaluation</h2>
            @if ($latestEvaluation)
                <p class="mt-1 text-xs text-slate-500">State {{ \App\Enums\ServiceState::tryFrom($latestEvaluation->state)?->label() ?? $latestEvaluation->state }} · due {{ $latestEvaluation->due_at?->format('d M Y H:i') }} · {{ $latestEvaluation->hours_elapsed }} h elapsed · evaluated {{ $latestEvaluation->evaluated_at?->diffForHumans() }}</p>
                <pre class="mt-3 overflow-x-auto rounded-lg bg-slate-900 p-3 text-[11px] leading-relaxed text-slate-200">{{ json_encode($latestEvaluation->inputs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
            @else
                <p class="mt-3 text-sm text-slate-500">No evaluation recorded.</p>
            @endif
            @if ($parcel->serviceStandard)
                <p class="mt-3 text-xs text-slate-500">Standard: {{ $parcel->serviceStandard->label() }}</p>
            @endif
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-2">
            <h2 class="text-sm font-semibold text-slate-900">Event timeline</h2>
            <ol class="mt-4 space-y-4">
                @forelse ($parcel->events as $event)
                    <li class="relative border-l-2 border-slate-200 pl-4">
                        <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full {{ in_array($event->type, ['exception', 'returned', 'cancelled'], true) ? 'bg-rose-500' : 'bg-indigo-500' }}"></span>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <p class="text-sm font-semibold text-slate-900">{{ \App\Support\ParcelEventLabel::for($event->type) }}</p>
                            <p class="text-xs text-slate-500">{{ $event->occurred_at?->format('d M Y H:i') }} · seq {{ $event->sequence }}</p>
                        </div>
                        <p class="text-xs text-slate-600">{{ $event->district?->name ?? '—' }} · source {{ $event->source }} · {{ $event->user?->name ?? $event->actor_type }}@if ($event->latitude !== null) · {{ $event->latitude }}, {{ $event->longitude }}@endif</p>
                        @if ($event->notes)<p class="mt-1 text-sm text-slate-700">{{ $event->notes }}</p>@endif
                    </li>
                @empty
                    <li class="text-sm text-slate-500">No events recorded.</li>
                @endforelse
            </ol>
        </section>

        <div class="space-y-6">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-900">Alerts</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse ($parcel->alerts as $alert)
                        <li>
                            <a href="{{ route('macra.alerts.show', $alert) }}" class="block rounded-lg border border-slate-200 p-2.5 hover:border-indigo-300">
                                <span class="font-medium text-slate-900">{{ $alert->title }}</span>
                                <span class="mt-1 flex gap-1.5"><span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $alert->statusEnum()->badgeClasses() }}">{{ $alert->statusEnum()->label() }}</span><span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600">{{ ucfirst($alert->severity) }}</span></span>
                            </a>
                        </li>
                    @empty
                        <li class="text-slate-500">No alerts.</li>
                    @endforelse
                </ul>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-900">Trace cases</h2>
                <ul class="mt-3 space-y-3 text-sm">
                    @forelse ($parcel->traces as $trace)
                        <li class="rounded-lg border border-slate-200 p-2.5">
                            <p class="font-semibold text-slate-900">{{ $trace->reference }} <span class="rounded-full bg-purple-100 px-2 py-0.5 text-[10px] font-semibold text-purple-800">{{ ucfirst($trace->status) }}</span></p>
                            <p class="mt-1 text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($trace->reason, 140) }}</p>
                            <p class="mt-1 text-xs text-slate-500">Opened {{ $trace->opened_at?->format('d M Y H:i') }} · due {{ $trace->due_at?->format('d M Y H:i') ?? '—' }}</p>
                            @if ($trace->operator_response)
                                <p class="mt-1 text-xs text-emerald-700">Operator responded {{ $trace->responded_at?->format('d M Y H:i') }}</p>
                            @endif
                            @if ($trace->isOpen() && auth()->user()->hasPermission('traces.manage'))
                                <form method="POST" action="{{ route('macra.traces.close', $trace) }}" class="mt-2 space-y-1.5">
                                    @csrf
                                    <input name="outcome" required maxlength="100" value="{{ old('outcome', 'resolved') }}" placeholder="Outcome (e.g. resolved, no breach)" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                    <textarea name="note" rows="2" maxlength="1000" placeholder="Closing note (optional)" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs"></textarea>
                                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-700">Close trace</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="text-slate-500">No traces.</li>
                    @endforelse
                </ul>

                @if (! $openTrace && auth()->user()->hasPermission('traces.manage'))
                    <form method="POST" action="{{ route('macra.parcels.traces.store', $parcel) }}" class="mt-4 space-y-2 border-t border-slate-100 pt-4">
                        @csrf
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open a trace case</h3>
                        <input name="reason" required maxlength="255" value="{{ old('reason') }}" placeholder="Reason for the trace" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        <input name="due_hours" type="number" min="1" max="720" placeholder="Response due in hours (optional)" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-500">Open trace</button>
                    </form>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-900">Complaints</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @forelse ($parcel->complaints as $complaint)
                        <li><a href="{{ route('macra.complaints.show', $complaint) }}" class="block rounded-lg border border-slate-200 p-2.5 hover:border-indigo-300"><span class="font-mono text-xs font-semibold text-indigo-600">{{ $complaint->reference }}</span> <span class="text-slate-700">· {{ ucfirst(str_replace('_', ' ', $complaint->category)) }}</span> <span class="mt-0.5 block text-[11px] text-slate-500">{{ $complaint->statusEnum()->label() }}</span></a></li>
                    @empty
                        <li class="text-slate-500">No complaints linked.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</div>
@endsection
