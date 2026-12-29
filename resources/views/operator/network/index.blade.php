@extends('layouts.app')

@section('title', 'Branches and agents')
@section('heading', 'Operator network')

@section('content')
<div class="grid gap-6 xl:grid-cols-2">
    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-bold">Branches and service points</h2>
        <form method="POST" action="{{ route('operator.network.branches.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
            @csrf
            <input name="name" required placeholder="Branch name" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="code" required placeholder="Branch code" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="district_id" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">District</option>@foreach($districts as $district)<option value="{{ $district->id }}">{{ $district->name }}</option>@endforeach</select>
            <input name="address" placeholder="Address" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button class="sm:col-span-2 rounded-lg bg-[#087E8B] px-4 py-2 text-sm font-bold text-white">Add branch</button>
        </form>
        <div class="mt-5 divide-y divide-slate-100">
            @forelse($branches as $branch)
                <div class="py-3"><p class="font-semibold">{{ $branch->name }}</p><p class="text-xs text-slate-500">{{ $branch->code }} · {{ $branch->district?->name }} · {{ $branch->agents->count() }} agent(s)</p></div>
            @empty
                <p class="py-6 text-sm text-slate-500">No branches have been registered.</p>
            @endforelse
        </div>
    </section>

    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="text-lg font-bold">Field agents</h2>
        <form method="POST" action="{{ route('operator.network.agents.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2">
            @csrf
            <input name="name" required placeholder="Full name" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="employee_no" required placeholder="Employee number" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="email" type="email" required placeholder="Email" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="phone" required placeholder="Mobile" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="branch_id" required class="rounded-lg border border-slate-300 px-3 py-2 text-sm"><option value="">Assigned branch</option>@foreach($branches as $branch)<option value="{{ $branch->id }}">{{ $branch->name }}</option>@endforeach</select>
            <input name="password" type="password" required placeholder="Temporary password" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="password_confirmation" type="password" required placeholder="Confirm password" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-bold text-white">Create agent</button>
        </form>
        <div class="mt-5 divide-y divide-slate-100">
            @forelse($agents as $agent)
                <div class="py-3"><p class="font-semibold">{{ $agent->user?->name }}</p><p class="text-xs text-slate-500">{{ $agent->employee_no }} · {{ $agent->branch?->name }} · {{ ucfirst($agent->status) }}</p></div>
            @empty
                <p class="py-6 text-sm text-slate-500">No field agents have been registered.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
