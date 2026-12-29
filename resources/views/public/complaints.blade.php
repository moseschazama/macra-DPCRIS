@extends('layouts.public')

@section('title', 'Lodge a complaint')

@section('content')
<div class="mx-auto grid max-w-5xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[1.3fr_0.7fr]">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <h1 class="text-2xl font-bold text-slate-900">Lodge a complaint</h1>
        <p class="mt-1 text-sm text-slate-600">Complaints are routed to the operator concerned and overseen by MACRA. You will receive a reference number to follow progress.</p>

        <form method="POST" action="{{ route('portal.complaints.store') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Your full name</label>
                    <input id="name" name="name" value="{{ old('name', auth()->user()?->name) }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700">Phone number</label>
                    <input id="phone" name="phone" value="{{ old('phone') }}" required
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Email <span class="text-slate-400">(optional)</span></label>
                    <input id="email" name="email" type="email" value="{{ old('email', auth()->user()?->email) }}"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="tracking_no" class="block text-sm font-medium text-slate-700">Tracking number <span class="text-slate-400">(if applicable)</span></label>
                    <input id="tracking_no" name="tracking_no" value="{{ old('tracking_no', $trackingNo) }}" placeholder="DP-2026-000001"
                           class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm uppercase focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label for="category" class="block text-sm font-medium text-slate-700">Category</label>
                    <select id="category" name="category" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @foreach (['delay' => 'Delay', 'lost' => 'Lost parcel', 'damaged' => 'Damaged parcel', 'overcharge' => 'Overcharging / tariff', 'conduct' => 'Staff conduct', 'licence' => 'Unlicensed operator', 'other' => 'Other'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="priority" class="block text-sm font-medium text-slate-700">Priority</label>
                    <select id="priority" name="priority" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @foreach (['normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('priority', 'normal') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="description" class="block text-sm font-medium text-slate-700">What happened?</label>
                <textarea id="description" name="description" rows="5" required maxlength="3000"
                          class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">{{ old('description') }}</textarea>
            </div>
            <div>
                <label for="evidence" class="block text-sm font-medium text-slate-700">Supporting evidence <span class="text-slate-400">(optional)</span></label>
                <input id="evidence" name="evidence[]" type="file" multiple accept=".jpg,.jpeg,.png,.pdf"
                       class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm file:mr-3 file:border-0 file:bg-slate-100 file:px-3 file:py-1 file:text-sm file:font-semibold file:text-slate-700">
                <p class="mt-1 text-xs text-slate-500">Up to 5 files. JPG, PNG or PDF, 5 MB each.</p>
            </div>
            <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Submit complaint</button>
        </form>
    </div>

    <aside class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Follow an existing complaint</h2>
            <form method="GET" action="{{ route('portal.complaints') }}" class="mt-3 flex gap-2">
                <label for="reference" class="sr-only">Complaint reference</label>
                <input id="reference" name="reference" placeholder="CMP-2026-0001" required
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm uppercase focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Open</button>
            </form>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-6 text-sm text-slate-600">
            <h2 class="text-base font-semibold text-slate-900">What happens next</h2>
            <ol class="mt-3 list-decimal space-y-2 pl-5">
                <li>The complaint is recorded and the operator is notified.</li>
                <li>Operator staff acknowledge, investigate and respond.</li>
                <li>MACRA can escalate or resolve the case.</li>
                <li>You rate the outcome through a short survey.</li>
            </ol>
        </div>
    </aside>
</div>
@endsection
