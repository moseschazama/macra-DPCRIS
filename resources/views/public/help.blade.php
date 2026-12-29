@extends('layouts.public')

@section('title', 'Help and support')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
    <h1 class="text-3xl font-bold">Help and support</h1>
    <div class="mt-8 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('portal.track') }}" class="rounded-xl border border-slate-200 bg-white p-6"><h2 class="font-bold">Track a parcel</h2><p class="mt-2 text-sm text-slate-600">Enter the national tracking number and verify your identity for protected details.</p></a>
        <a href="{{ route('portal.complaints') }}" class="rounded-xl border border-slate-200 bg-white p-6"><h2 class="font-bold">Report a problem</h2><p class="mt-2 text-sm text-slate-600">Lodge a complaint, attach evidence and follow the investigation.</p></a>
        <a href="{{ route('portal.chat') }}" class="rounded-xl border border-slate-200 bg-white p-6"><h2 class="font-bold">Ask the assistant</h2><p class="mt-2 text-sm text-slate-600">Get a grounded answer in English or Chichewa where an intent is recognised.</p></a>
        <a href="{{ route('customer.register') }}" class="rounded-xl border border-slate-200 bg-white p-6"><h2 class="font-bold">Create an account</h2><p class="mt-2 text-sm text-slate-600">Manage linked parcels, addresses and complaint updates.</p></a>
    </div>
</div>
@endsection
