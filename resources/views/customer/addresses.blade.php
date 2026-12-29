@extends('layouts.app')

@section('title', 'Delivery addresses')
@section('heading', 'Saved delivery addresses')

@section('content')
<div class="grid gap-6 lg:grid-cols-[0.8fr_1.2fr]">
    <form method="POST" action="{{ route('customer.addresses.store') }}" class="h-fit rounded-xl border border-slate-200 bg-white p-5">
        @csrf
        <h2 class="font-bold text-slate-900">Add address</h2>
        <div class="mt-4 space-y-3">
            <input name="label" required placeholder="Label (Home, Office)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="recipient_name" required placeholder="Recipient name" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="phone" required placeholder="Mobile number" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="district_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">District</option>@foreach($districts as $district)<option value="{{ $district->id }}">{{ $district->name }}</option>@endforeach</select>
            <textarea name="address_line" required rows="3" placeholder="Address" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            <textarea name="delivery_notes" rows="2" placeholder="Delivery notes (optional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1"> Set as default</label>
            <button class="rounded-lg bg-[#087E8B] px-4 py-2 text-sm font-semibold text-white">Save address</button>
        </div>
    </form>
    <div class="grid gap-3 sm:grid-cols-2">
        @forelse($addresses as $address)
            <article class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex justify-between"><h3 class="font-bold">{{ $address->label }}</h3>@if($address->is_default)<span class="rounded-full bg-teal-50 px-2 py-1 text-xs font-bold text-teal-700">Default</span>@endif</div>
                <p class="mt-3 text-sm text-slate-700">{{ $address->recipient_name }} · {{ $address->phone }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ $address->address_line }}<br>{{ $address->district?->name }}</p>
                <form method="POST" action="{{ route('customer.addresses.destroy', $address) }}" class="mt-4" onsubmit="return confirm('Remove this address?')">@csrf @method('DELETE')<button class="text-xs font-semibold text-rose-600">Remove</button></form>
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">No saved addresses.</p>
        @endforelse
    </div>
</div>
@endsection
