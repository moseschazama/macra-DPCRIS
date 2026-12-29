@extends('layouts.app')

@section('title', 'Devices')
@section('heading', 'Field agent devices')

@section('content')
<div class="space-y-5">
    <p class="text-sm text-slate-600">Devices registered by field agents when they sign in to the PWA. Revoking a device blocks its next API sign-in; the agent keeps their account.</p>

    <div class="space-y-4">
        @forelse ($agents as $agent)
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">{{ $agent->user?->name ?? 'Agent #'.$agent->id }} <span class="font-normal text-slate-500">· {{ $agent->employee_no }}</span></h2>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $agent->user?->email }} · {{ $agent->branch?->name ?? 'No branch' }} · profile {{ $agent->status }}</p>
                    </div>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $agent->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst($agent->status) }}</span>
                </div>
                @if ($agent->devices->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">No devices registered yet. The agent's first PWA or API sign-in registers a device.</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <tr><th class="py-2 pr-4">Device</th><th class="py-2 pr-4">Platform</th><th class="py-2 pr-4">Last seen</th><th class="py-2 pr-4">Status</th><th class="py-2"></th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($agent->devices as $device)
                                    <tr>
                                        <td class="py-2.5 pr-4"><span class="font-medium text-slate-800">{{ $device->label ?? 'Unnamed device' }}</span><span class="block font-mono text-[11px] text-slate-500">{{ $device->device_uuid }}</span></td>
                                        <td class="py-2.5 pr-4 text-xs">{{ $device->platform ?? '—' }}</td>
                                        <td class="py-2.5 pr-4 text-xs text-slate-500">{{ $device->last_seen_at?->format('d M Y H:i') ?? '—' }}</td>
                                        <td class="py-2.5 pr-4"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $device->isRevoked() ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">{{ $device->isRevoked() ? 'Revoked' : 'Active' }}</span></td>
                                        <td class="py-2.5 text-right">
                                            @if (! $device->isRevoked())
                                                <form method="POST" action="{{ route('operator.devices.revoke', $device) }}" onsubmit="return confirm('Revoke this device? The agent will need to sign in from another device.')">
                                                    @csrf
                                                    <button type="submit" class="rounded-md border border-rose-300 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50">Revoke</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">No field agents are registered for this operator. Create one under Users with the Field Agent role.</div>
        @endforelse
    </div>
</div>
@endsection
