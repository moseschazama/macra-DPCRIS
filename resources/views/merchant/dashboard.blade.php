@extends('layouts.app')

@section('title', 'Merchant shipments')
@section('heading', 'Merchant fulfilment')

@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div><p class="text-sm text-slate-500">{{ $merchant->business_name }} · {{ $merchant->operator?->name }}</p><h2 class="text-xl font-bold">Shipment orders</h2></div>
        <a href="{{ route('merchant.shipments.create') }}" class="rounded-lg bg-[#087E8B] px-4 py-2 text-sm font-semibold text-white">Create shipment</a>
    </div>
    @if($merchant->status !== 'active')
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-900">Your merchant account is pending operator activation. You can prepare records, but new shipments require activation.</div>
    @endif
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-5 py-3 text-left">External order</th><th class="px-5 py-3 text-left">Tracking</th><th class="px-5 py-3 text-left">Status</th><th class="px-5 py-3 text-left">Created</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($merchant->shipments as $shipment)
                        <tr><td class="px-5 py-3 font-mono">{{ $shipment->external_order_id }}</td><td class="px-5 py-3 font-mono font-bold">{{ $shipment->parcel?->tracking_no ?? 'Pending' }}</td><td class="px-5 py-3">{{ ucfirst($shipment->status) }}</td><td class="px-5 py-3 text-slate-500">{{ $shipment->created_at?->format('d M Y H:i') }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">No merchant shipments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
