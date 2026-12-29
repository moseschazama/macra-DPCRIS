@extends('layouts.app')

@section('title', $operator->name.' fees and revenue')
@section('heading', $operator->name.' · fees and revenue')

@section('content')
@php
    $canManage = auth()->user()->hasPermission('fees.manage');
@endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Period {{ $period }}</p>
            <h2 class="text-lg font-semibold text-slate-900">{{ $operator->name }}</h2>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('macra.revenue.show', $operator) }}" class="flex items-end gap-2 text-sm">
                <select name="period" class="rounded-lg border border-slate-300 px-2.5 py-2">
                    @foreach ($periods as $option)
                        <option value="{{ $option }}" @selected($option === $period)>{{ $option }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Show</button>
            </form>
            <a href="{{ route('macra.revenue.index', ['period' => $period]) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">All operators</a>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Recorded vs declared parcels</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($recorded['parcels']) }} @if ($declaration) <span class="text-base font-medium text-slate-500">/ {{ number_format($declaration->declared_parcels) }}</span> @endif</p>
            <p class="mt-1 text-xs {{ $volumeVariance !== null && $volumeVariance !== 0 ? 'text-rose-600' : 'text-slate-500' }}">
                @if ($volumeVariance === null)
                    No declaration for this period.
                @else
                    Variance {{ number_format($volumeVariance) }} parcel(s)
                @endif
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Recorded charges</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">MWK {{ number_format($recorded['charges_mwk'], 0) }}</p>
            <p class="mt-1 text-xs text-slate-500">Tariff expects MWK {{ number_format($recorded['expected_mwk'], 0) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Declared revenue</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $declaration ? 'MWK '.number_format((float) $declaration->declared_revenue_mwk, 0) : '—' }}</p>
            <p class="mt-1 text-xs {{ $revenueVariance !== null && abs($revenueVariance) > 0.009 ? 'text-rose-600' : 'text-slate-500' }}">
                @if ($revenueVariance === null)
                    Awaiting declaration
                @else
                    Variance MWK {{ number_format($revenueVariance, 0) }}
                @endif
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Fee for {{ $period }}</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ $assessment ? 'MWK '.number_format((float) $assessment->assessed_mwk, 0) : 'Not assessed' }}</p>
            @if ($assessment)
                <p class="mt-1 text-xs text-slate-500">Paid MWK {{ number_format((float) $assessment->paid_mwk, 0) }} · balance MWK {{ number_format((float) $assessment->outstanding_mwk, 0) }} · due {{ $assessment->due_date?->format('d M Y') }}</p>
            @endif
        </div>
    </div>

    @if ($canManage)
        <div class="grid gap-4 lg:grid-cols-3">
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-900">Assess the fee</h2>
                <p class="mt-1 text-xs text-slate-500">The fee uses recorded charges for the period. A repeat run keeps payments and never adds a second assessment.</p>
                <form method="POST" action="{{ route('macra.revenue.assess', $operator) }}" class="mt-3 flex items-end gap-2">
                    @csrf
                    <input type="hidden" name="period" value="{{ $period }}">
                    <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">{{ $assessment ? 'Re-assess ' : 'Assess ' }}{{ $period }}</button>
                </form>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-900">Record a payment</h2>
                @if ($assessment)
                    <form method="POST" action="{{ route('macra.revenue.payment', $assessment) }}" class="mt-3 space-y-2 text-sm">
                        @csrf
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-600">Amount (MWK)</span>
                            <input type="number" name="amount_mwk" step="0.01" min="0.01" value="{{ (float) $assessment->outstanding_mwk > 0 ? $assessment->outstanding_mwk : '' }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2">
                        </label>
                        <label class="block">
                            <span class="text-xs font-semibold text-slate-600">Payment reference</span>
                            <input type="text" name="payment_reference" maxlength="80" placeholder="e.g. MACRA-PAY-2026-09" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2">
                        </label>
                        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-500">Record payment</button>
                        <p class="text-[11px] text-slate-500">A repeated reference is ignored, so a fee is never paid twice by mistake.</p>
                    </form>
                @else
                    <p class="mt-3 text-xs text-slate-500">Assess the fee first.</p>
                @endif
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-slate-900">Declare revenue</h2>
                <form method="POST" action="{{ route('macra.revenue.declaration', $operator) }}" class="mt-3 space-y-2 text-sm">
                    @csrf
                    <input type="hidden" name="period" value="{{ $period }}">
                    <label class="block">
                        <span class="text-xs font-semibold text-slate-600">Declared parcels</span>
                        <input type="number" name="declared_parcels" min="0" value="{{ $declaration->declared_parcels ?? $recorded['parcels'] }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </label>
                    <label class="block">
                        <span class="text-xs font-semibold text-slate-600">Declared revenue (MWK)</span>
                        <input type="number" name="declared_revenue_mwk" step="0.01" min="0" value="{{ $declaration->declared_revenue_mwk ?? $recorded['charges_mwk'] }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2">
                    </label>
                    <button type="submit" class="w-full rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Save declaration</button>
                </form>
            </section>
        </div>

        <form method="POST" action="{{ route('macra.revenue.reconcile', $operator) }}" class="flex flex-wrap items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            @csrf
            <input type="hidden" name="period" value="{{ $period }}">
            <button type="submit" class="rounded-lg bg-teal-600 px-4 py-2 text-xs font-semibold text-white hover:bg-teal-500">Run reconciliation for {{ $period }}</button>
            <span class="text-xs text-slate-500">Detects missing declarations, volume and revenue variances, omitted transactions, duplicates, tariff exceptions and unpaid fees.</span>
        </form>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Reconciliation exceptions for {{ $period }}</h2>
        </div>
        @if ($exceptions->isEmpty())
            <p class="px-5 py-6 text-sm text-slate-500">No exceptions recorded for this period. Run the reconciliation to check the figures.</p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($exceptions as $exception)
                    <li class="px-5 py-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-slate-900">
                                    <span class="font-mono text-xs text-slate-500">{{ $exception->reference }}</span>
                                    {{ \App\Models\ReconciliationException::typeLabel($exception->type) }}
                                </p>
                                <p class="mt-1 text-xs text-slate-600">{{ $exception->description }}</p>
                                <p class="mt-1 text-[11px] text-slate-500">
                                    Detected {{ $exception->detected_at?->format('d M Y H:i') }}
                                    @if ($exception->parcel) · Parcel <a href="{{ route('macra.parcels.show', $exception->parcel) }}" class="font-mono text-indigo-600 underline">{{ $exception->parcel->tracking_no }}</a> @endif
                                    @if ($exception->reviewer) · Reviewed by {{ $exception->reviewer->name }} @endif
                                </p>
                                @if ($exception->review_note)
                                    <p class="mt-1 rounded-lg bg-slate-50 px-2 py-1 text-xs text-slate-700">{{ $exception->review_note }}</p>
                                @endif
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $exception->severityBadgeClasses() }}">{{ ucfirst($exception->severity) }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $exception->badgeClasses() }}">{{ \App\Models\ReconciliationException::statusLabel($exception->status) }}</span>
                            </div>
                        </div>

                        @if ($exception->expected_mwk !== null || $exception->actual_mwk !== null)
                            <dl class="mt-2 flex flex-wrap gap-4 text-[11px] text-slate-600">
                                <div><dt class="inline font-semibold">Expected:</dt> <dd class="inline">MWK {{ number_format((float) ($exception->expected_mwk ?? 0), 2) }}</dd></div>
                                <div><dt class="inline font-semibold">Recorded:</dt> <dd class="inline">MWK {{ number_format((float) ($exception->actual_mwk ?? 0), 2) }}</dd></div>
                                @if ($exception->variance_mwk !== null)
                                    <div><dt class="inline font-semibold">Variance:</dt> <dd class="inline {{ abs((float) $exception->variance_mwk) > 0.009 ? 'text-rose-600' : '' }}">MWK {{ number_format((float) $exception->variance_mwk, 2) }}</dd></div>
                                @endif
                                @if ($exception->variance_parcels !== null)
                                    <div><dt class="inline font-semibold">Parcels:</dt> <dd class="inline">{{ number_format($exception->variance_parcels) }}</dd></div>
                                @endif
                            </dl>
                        @endif

                        @if ($canManage)
                            <form method="POST" action="{{ route('macra.revenue.review', $exception) }}" class="mt-3 flex flex-wrap items-end gap-2 text-xs">
                                @csrf
                                <label class="flex flex-col gap-1">
                                    <span class="font-semibold text-slate-600">Review status</span>
                                    <select name="status" class="rounded-lg border border-slate-300 px-2 py-1.5">
                                        @foreach (['open' => 'Open', 'under_review' => 'Under review', 'resolved' => 'Resolved', 'accepted' => 'Accepted as explained'] as $value => $label)
                                            <option value="{{ $value }}" @selected($exception->status === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="flex min-w-[16rem] flex-1 flex-col gap-1">
                                    <span class="font-semibold text-slate-600">Officer note</span>
                                    <input type="text" name="review_note" maxlength="500" value="{{ $exception->review_note }}" class="rounded-lg border border-slate-300 px-2 py-1.5">
                                </label>
                                <button type="submit" class="rounded-lg bg-slate-900 px-3 py-1.5 font-semibold text-white hover:bg-slate-700">Save review</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="border-t border-slate-100 px-5 py-3">{{ $exceptions->links() }}</div>
        @endif
    </section>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Fee history</h2>
            @if ($feeHistory->isEmpty())
                <p class="mt-3 text-sm text-slate-500">No fee assessment yet.</p>
            @else
                <table class="mt-3 min-w-full text-sm">
                    <thead class="text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr><th class="py-1">Period</th><th class="py-1">Assessed</th><th class="py-1">Paid</th><th class="py-1">Balance</th><th class="py-1">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($feeHistory as $fee)
                            <tr>
                                <td class="py-1.5 font-mono text-xs">{{ $fee->period }}</td>
                                <td class="py-1.5">{{ number_format((float) $fee->assessed_mwk, 0) }}</td>
                                <td class="py-1.5">{{ number_format((float) $fee->paid_mwk, 0) }}</td>
                                <td class="py-1.5">{{ number_format((float) $fee->outstanding_mwk, 0) }}</td>
                                <td class="py-1.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $fee->statusBadgeClasses() }}">{{ $fee->statusLabel() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-sm font-semibold text-slate-900">Fee event ledger</h2>
            @if ($assessment === null || $assessment->events->isEmpty())
                <p class="mt-3 text-sm text-slate-500">No events for {{ $period }}.</p>
            @else
                <ol class="mt-3 space-y-3 text-sm">
                    @foreach ($assessment->events as $event)
                        <li class="border-l-2 border-slate-200 pl-3">
                            <p class="font-medium text-slate-900">{{ ucfirst($event->type) }}
                                @if ($event->amount_mwk !== null)
                                    <span class="font-normal text-slate-500">· MWK {{ number_format((float) $event->amount_mwk, 2) }}</span>
                                @endif
                            </p>
                            <p class="text-xs text-slate-500">{{ $event->occurred_at?->format('d M Y H:i') }} · {{ $event->actor_label ?? 'system' }}</p>
                            @if ($event->body)
                                <p class="mt-0.5 text-xs text-slate-600">{{ $event->body }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
</div>
@endsection
