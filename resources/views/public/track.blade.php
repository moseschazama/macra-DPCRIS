@extends('layouts.public')

@section('title', 'Track a parcel')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-bold text-slate-900">Track your parcel</h1>
        <p class="mt-1 text-sm text-slate-600">Enter the tracking number printed on the receipt or sent by your courier (for example <code class="rounded bg-slate-100 px-1.5 py-0.5">DP-2026-000001</code>).</p>
        <form method="GET" action="{{ route('portal.track') }}" class="mt-5 flex flex-col gap-3 sm:flex-row">
            <label for="tracking_no" class="sr-only">Tracking number</label>
            <input id="tracking_no" name="tracking_no" value="{{ $tracking }}" required placeholder="DP-2026-000001"
                   class="flex-1 rounded-lg border border-slate-300 px-3 py-2.5 font-mono text-sm uppercase tracking-wide focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Track parcel</button>
        </form>
    </div>

    @if ($tracking !== '' && $parcel === null)
        <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            No parcel was found with tracking number <strong class="font-mono">{{ $tracking }}</strong>. Check the number and try again, or
            <a href="{{ route('portal.complaints') }}" class="underline">lodge a complaint</a> if you believe it was registered.
        </div>
    @endif

    @if ($parcel)
        <div class="mt-6 space-y-5">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-slate-500">Tracking number</p>
                        <p class="mt-1 font-mono text-xl font-bold text-slate-900">{{ $parcel->tracking_no }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ $parcel->operator?->name }} · {{ ucfirst(str_replace('_', ' ', $parcel->service_type ?? 'standard')) }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $parcel->statusEnum()->badgeClasses() }}">{{ $parcel->statusEnum()->label() }}</span>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $parcel->serviceStateEnum()->badgeClasses() }}">{{ $parcel->serviceStateEnum()->label() }}</span>
                        @if ($parcel->tariff_mismatch)
                            <span class="rounded-full bg-orange-100 px-2.5 py-1 text-xs font-semibold text-orange-800">Tariff query</span>
                        @endif
                    </div>
                </div>

                <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Origin</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $parcel->originDistrict?->name ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Destination</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $parcel->destinationDistrict?->name ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Registered</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $parcel->registered_at?->format('d M Y H:i') ?? 'N/A' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">{{ $parcel->delivered_at ? 'Delivered' : 'Commitment due' }}</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ ($parcel->delivered_at ?? $parcel->commitment_due_at)?->format('d M Y H:i') ?? 'N/A' }}</dd>
                    </div>
                </dl>
            </div>

            @if (! $verified)
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-slate-900">Sender &amp; receiver details are protected</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        To protect personal data, contact details are masked. Request a one-time code to confirm you are the sender or receiver, and the full details will be shown for 30 minutes on this device.
                    </p>
                    <dl class="mt-4 grid gap-4 rounded-xl border border-slate-100 bg-slate-50 p-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sender</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">{{ \App\Support\Mask::name($parcel->sender_name) }}</dd>
                            <dd class="text-slate-600">{{ \App\Support\Mask::phone($parcel->sender_phone) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Receiver</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">{{ \App\Support\Mask::name($parcel->receiver_name) }}</dd>
                            <dd class="text-slate-600">{{ \App\Support\Mask::phone($parcel->receiver_phone) }}</dd>
                        </div>
                    </dl>
                    <form method="POST" action="{{ route('portal.track.verify.start', $parcel->tracking_no) }}" class="mt-4 flex flex-col gap-3 sm:flex-row">
                        @csrf
                        <button type="submit" name="contact_type" value="receiver" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Send code to receiver phone</button>
                        <button type="submit" name="contact_type" value="sender" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Send code to sender phone</button>
                    </form>
                    <p class="mt-2 text-xs text-slate-500">Demo environment: the SMS is simulated and the code is shown on the next screen.</p>
                </div>
            @else
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
                    <p class="text-sm font-semibold text-emerald-900">Identity verified for this session</p>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Sender</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">{{ $parcel->sender_name }}</dd>
                            <dd class="text-slate-700">{{ $parcel->sender_phone }}@if ($parcel->sender_email) · {{ $parcel->sender_email }}@endif</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Receiver</dt>
                            <dd class="mt-0.5 font-medium text-slate-900">{{ $parcel->receiver_name }}</dd>
                            <dd class="text-slate-700">{{ $parcel->receiver_phone }}@if ($parcel->receiver_email) · {{ $parcel->receiver_email }}@endif</dd>
                        </div>
                    </dl>
                    @if (! in_array($parcel->status, ['collected', 'cancelled', 'returned'], true))
                        <form method="POST" action="{{ route('portal.track.confirm_delivery', $parcel->tracking_no) }}" class="mt-5 rounded-xl border border-emerald-300 bg-white p-4">
                            @csrf
                            <p class="text-sm font-bold text-slate-900">Confirm delivery receipt</p>
                            <div class="mt-3 grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                                <input name="recipient_name" value="{{ $parcel->receiver_name }}" required maxlength="150" placeholder="Recipient name" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <input name="notes" maxlength="500" placeholder="Delivery notes (optional)" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white">Confirm received</button>
                            </div>
                        </form>
                    @endif
                </div>
            @endif

            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-semibold text-slate-900">Event history</h2>
                    <span class="text-xs text-slate-500">{{ $timeline->count() }} event(s)</span>
                </div>
                @if ($timeline->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">No events have been recorded yet.</p>
                @else
                    <ol class="mt-5 space-y-4">
                        @foreach ($timeline as $event)
                            <li class="relative border-l-2 border-slate-200 pl-4">
                                <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full {{ in_array($event->type, ['exception', 'returned', 'cancelled'], true) ? 'bg-rose-500' : 'bg-indigo-500' }}"></span>
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <p class="text-sm font-semibold text-slate-900">{{ \App\Support\ParcelEventLabel::for($event->type) }}</p>
                                    <p class="text-xs text-slate-500">{{ $event->occurred_at?->format('d M Y H:i') }}</p>
                                </div>
                                <p class="text-xs text-slate-600">{{ $event->district?->name ?? '—' }}@if ($verified && $event->notes) · {{ $event->notes }}@endif</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>

            <div class="flex flex-wrap gap-3">
                <a href="{{ route('portal.chat', ['tracking_no' => $parcel->tracking_no]) }}" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Ask the assistant about this parcel</a>
                <a href="{{ route('portal.complaints', ['tracking_no' => $parcel->tracking_no]) }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Lodge a complaint</a>
            </div>
        </div>
    @endif
</div>
@endsection
