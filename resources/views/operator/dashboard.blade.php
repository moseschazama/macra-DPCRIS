@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', $operator->name.' · Overview')

@section('content')
<div class="space-y-6">
    @if (! $summary['licence_valid'])
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-900">
            <p><strong>Licence attention needed.</strong> Your latest synced licence is not valid at this time{{ $summary['licence_expires_at'] ? ' (expires '.$summary['licence_expires_at'].')' : '' }}. New registrations may be rejected.</p>
            <a href="{{ route('operator.licence.index') }}" class="rounded-md bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-600">View licence</a>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total parcels</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ number_format($summary['total_parcels']) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($summary['active_parcels']) }} active · {{ number_format($summary['delivered_parcels']) }} collected</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">On-time delivery</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ $summary['on_time_rate'] !== null ? $summary['on_time_rate'].'%' : '—' }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($summary['delivered_on_time']) }} on time · {{ number_format($summary['delivered_late']) }} late</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Delayed / at risk</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ number_format($summary['delayed_parcels']) }} <span class="text-base font-semibold text-amber-600">/ {{ number_format($summary['at_risk_parcels']) }}</span></p>
            <p class="mt-1 text-xs text-slate-500">Avg risk score {{ $summary['avg_risk_score'] ?? '—' }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open alerts</p>
            <p class="mt-1 text-3xl font-bold text-slate-900">{{ number_format($summary['open_alerts']) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($summary['high_alerts']) }} high or critical · {{ number_format($summary['open_traces']) }} open trace(s)</p>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Open complaints</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($summary['open_complaints']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tariff mismatches</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">{{ number_format($summary['tariff_mismatch_count']) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Charges applied</p>
            <p class="mt-1 text-2xl font-bold text-slate-900">MWK {{ number_format($summary['revenue_applied_mwk'], 0) }}</p>
            <p class="mt-1 text-xs text-slate-500">Expected MWK {{ number_format($summary['revenue_expected_mwk'], 0) }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Licence</p>
            <p class="mt-1 text-lg font-bold {{ $summary['licence_valid'] ? 'text-emerald-700' : 'text-rose-700' }}">{{ $summary['licence_valid'] ? 'Valid' : 'Not valid' }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $summary['licence_no'] ?? 'Not synced' }}</p>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Recent compliance alerts</h2>
                <a href="{{ route('operator.alerts.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($recentAlerts as $alert)
                    <li class="flex items-start justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('operator.alerts.show', $alert) }}" class="block truncate text-sm font-medium text-slate-900 hover:text-indigo-600">{{ $alert->title }}</a>
                            <p class="text-xs text-slate-500">{{ $alert->rule_code }} · {{ $alert->parcel?->tracking_no }} · {{ $alert->last_detected_at?->diffForHumans() }}</p>
                        </div>
                        <div class="flex shrink-0 gap-1.5">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $alert->statusEnum()->badgeClasses() }}">{{ $alert->statusEnum()->label() }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ \App\Enums\AlertSeverity::tryFrom($alert->severity)?->badgeClasses() ?? 'bg-slate-100 text-slate-600' }}">{{ ucfirst($alert->severity) }}</span>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">No alerts detected. All parcels are within standard.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Active parcels</h2>
                <a href="{{ route('operator.parcels.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($activeParcels as $parcel)
                    <li class="flex items-center justify-between gap-3 px-5 py-3">
                        <div class="min-w-0">
                            <a href="{{ route('operator.parcels.show', $parcel) }}" class="font-mono text-sm font-semibold text-slate-900 hover:text-indigo-600">{{ $parcel->tracking_no }}</a>
                            <p class="truncate text-xs text-slate-500">{{ $parcel->originDistrict?->name }} → {{ $parcel->destinationDistrict?->name }} · due {{ $parcel->commitment_due_at?->format('d M H:i') ?? '—' }}</p>
                        </div>
                        <div class="flex shrink-0 gap-1.5">
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $parcel->statusEnum()->badgeClasses() }}">{{ $parcel->statusEnum()->label() }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $parcel->serviceStateEnum()->badgeClasses() }}">{{ $parcel->serviceStateEnum()->label() }}</span>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">No active parcels.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm xl:col-span-2">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Open trace cases</h2>
                <a href="{{ route('operator.traces.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View all</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($openTraces as $trace)
                    <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ $trace->reference }} <span class="font-normal text-slate-500">· {{ $trace->parcel?->tracking_no }}</span></p>
                            <p class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($trace->reason, 140) }}</p>
                        </div>
                        <div class="text-right text-xs">
                            <span class="rounded-full bg-purple-100 px-2 py-0.5 font-semibold text-purple-800">{{ ucfirst($trace->status) }}</span>
                            <p class="mt-1 text-slate-500">Respond by {{ $trace->due_at?->format('d M H:i') ?? '—' }}</p>
                        </div>
                    </li>
                @empty
                    <li class="px-5 py-6 text-sm text-slate-500">No open trace cases.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
