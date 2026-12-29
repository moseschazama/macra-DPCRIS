@extends('layouts.app')

@section('title', 'Alerts')
@section('heading', 'Compliance alerts')

@section('content')
<div class="space-y-5">
    <form method="GET" action="{{ route('operator.alerts.index') }}" class="flex flex-wrap items-center gap-2 text-sm">
        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
            <option value="">All statuses</option>
            @foreach (\App\Enums\AlertStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="severity" class="rounded-lg border border-slate-300 px-2.5 py-2 text-sm">
            <option value="">All severities</option>
            @foreach (\App\Enums\AlertSeverity::cases() as $severity)
                <option value="{{ $severity->value }}" @selected(request('severity') === $severity->value)>{{ $severity->label() }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-700">Filter</button>
    </form>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Alert</th>
                        <th class="px-4 py-3">Parcel</th>
                        <th class="px-4 py-3">Rule</th>
                        <th class="px-4 py-3">Severity</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Last detected</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($alerts as $alert)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><a href="{{ route('operator.alerts.show', $alert) }}" class="font-medium text-indigo-600 hover:underline">{{ $alert->title }}</a></td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $alert->parcel?->tracking_no ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $alert->rule_code }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ \App\Enums\AlertSeverity::tryFrom($alert->severity)?->badgeClasses() ?? 'bg-slate-100 text-slate-600' }}">{{ ucfirst($alert->severity) }}</span></td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $alert->statusEnum()->badgeClasses() }}">{{ $alert->statusEnum()->label() }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $alert->last_detected_at?->format('d M Y H:i') }} · x{{ $alert->detected_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No alerts match the current filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($alerts->hasPages())
            <div class="border-t border-slate-100 px-4 py-3">{{ $alerts->links() }}</div>
        @endif
    </div>
</div>
@endsection
