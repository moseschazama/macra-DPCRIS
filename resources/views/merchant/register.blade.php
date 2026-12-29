@extends('layouts.public')

@section('title', 'Merchant registration')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl">
        <div class="bg-[#102A43] px-8 py-7 text-white"><p class="text-xs font-bold uppercase tracking-[0.2em] text-teal-300">Merchant network</p><h1 class="mt-2 text-3xl font-bold">Register your business</h1></div>
        <form method="POST" action="{{ route('merchant.register.submit') }}" class="grid gap-5 p-8 sm:grid-cols-2">
            @csrf
            <label class="sm:col-span-2"><span class="text-sm font-semibold text-slate-700">Business name</span><input name="business_name" value="{{ old('business_name') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
            <label><span class="text-sm font-semibold text-slate-700">Registration number</span><input name="registration_no" value="{{ old('registration_no') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
            <label><span class="text-sm font-semibold text-slate-700">Preferred operator</span><select name="operator_id" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"><option value="">Select operator</option>@foreach($operators as $operator)<option value="{{ $operator->id }}">{{ $operator->name }}</option>@endforeach</select></label>
            <label><span class="text-sm font-semibold text-slate-700">Contact phone</span><input name="contact_phone" value="{{ old('contact_phone') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
            <label><span class="text-sm font-semibold text-slate-700">Contact email</span><input type="email" name="contact_email" value="{{ old('contact_email') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
            <label><span class="text-sm font-semibold text-slate-700">Password</span><input type="password" name="password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
            <label><span class="text-sm font-semibold text-slate-700">Confirm password</span><input type="password" name="password_confirmation" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5"></label>
            <button type="submit" class="sm:col-span-2 rounded-lg bg-[#087E8B] px-5 py-3 text-sm font-bold text-white">Submit merchant account</button>
        </form>
    </div>
</div>
@endsection
