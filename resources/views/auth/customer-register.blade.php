@extends('layouts.public')

@section('title', 'Create customer account')

@section('content')
<div class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
    <div class="grid overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl lg:grid-cols-[0.85fr_1.15fr]">
        <aside class="bg-[#102A43] p-8 text-white">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-teal-300">DPCRIS customer</p>
            <h1 class="mt-4 text-3xl font-bold">One account. Every parcel.</h1>
            <p class="mt-3 text-sm leading-6 text-slate-300">Track parcels connected to your mobile number or email, manage delivery addresses and follow complaints from submission to resolution.</p>
        </aside>
        <form method="POST" action="{{ route('customer.register.submit') }}" class="p-8 sm:p-10">
            @csrf
            <h2 class="text-xl font-bold text-slate-900">Create your account</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <label class="sm:col-span-2"><span class="text-sm font-semibold text-slate-700">Full name</span><input name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
                <label><span class="text-sm font-semibold text-slate-700">Mobile number</span><input name="phone" value="{{ old('phone') }}" required placeholder="+265..." class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
                <label><span class="text-sm font-semibold text-slate-700">Email</span><input type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
                <label><span class="text-sm font-semibold text-slate-700">Password</span><input type="password" name="password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
                <label><span class="text-sm font-semibold text-slate-700">Confirm password</span><input type="password" name="password_confirmation" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
            </div>
            <button class="mt-6 rounded-lg bg-[#087E8B] px-5 py-3 text-sm font-bold text-white hover:bg-[#076a75]" type="submit">Create account</button>
        </form>
    </div>
</div>
@endsection
