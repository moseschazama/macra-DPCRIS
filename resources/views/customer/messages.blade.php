@extends('layouts.app')

@section('title', 'Messages')
@section('heading', 'Customer messages')

@section('content')
<div class="space-y-5">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Notifications and updates</h2>
        <p class="mt-1 text-sm text-slate-500">Local delivery confirmations and system messages linked to your account.</p>
    </div>

    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="divide-y divide-slate-100">
            @forelse ($messages as $message)
                <article class="px-5 py-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900">{{ $message->subject ?: 'DPCRIS update' }}</p>
                            <p class="mt-1 text-sm leading-6 text-slate-600">{{ $message->body ?: 'A system update was recorded.' }}</p>
                        </div>
                        <div class="text-right">
                            <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $message->status === 'sent' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($message->status) }}</span>
                            <p class="mt-1 text-xs text-slate-500">{{ strtoupper($message->channel) }} · {{ $message->queued_at?->format('d M Y H:i') }}</p>
                        </div>
                    </div>
                    @if ($message->parcel)
                        <a href="{{ route('portal.track', ['tracking_no' => $message->parcel->tracking_no]) }}" class="mt-3 inline-block text-xs font-bold text-[#087E8B] hover:underline">View parcel {{ $message->parcel->tracking_no }}</a>
                    @endif
                </article>
            @empty
                <p class="px-5 py-10 text-center text-sm text-slate-500">No messages have been generated for this account yet.</p>
            @endforelse
        </div>
    </section>

    {{ $messages->links() }}
</div>
@endsection
