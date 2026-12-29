@extends('layouts.app')

@section('title', 'Profile and privacy')
@section('heading', 'Profile and privacy')

@section('content')
<div class="mx-auto max-w-3xl space-y-6">
    <form method="POST" action="{{ route('customer.profile.update') }}" class="rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @method('PUT')
        <h2 class="text-lg font-bold text-slate-900">Personal profile</h2>
        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <label><span class="text-sm font-semibold">Full name</span><input name="name" value="{{ old('name', $user->name) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label><span class="text-sm font-semibold">Mobile number</span><input name="phone" value="{{ old('phone', $user->phone) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
            <label class="sm:col-span-2"><span class="text-sm font-semibold">Email</span><input type="email" name="email" value="{{ old('email', $user->email) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2"></label>
        </div>
        <button class="mt-5 rounded-lg bg-[#087E8B] px-4 py-2 text-sm font-bold text-white">Save profile</button>
    </form>

    <section class="rounded-xl border border-slate-200 bg-white p-6">
        <h2 class="text-lg font-bold text-slate-900">Privacy controls</h2>
        <p class="mt-2 text-sm leading-6 text-slate-600">Personal parcel information is masked unless a sender or receiver identity check is completed. Address and profile updates are recorded in the audit trail.</p>
        <div class="mt-4 flex flex-wrap gap-3">
            <a href="{{ route('portal.privacy') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Privacy information</a>
            <a href="{{ route('password.edit') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold">Change password</a>
        </div>
    </section>
</div>
@endsection
