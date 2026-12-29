@extends('layouts.app')

@section('title', 'New API client')
@section('heading', 'Create API client')

@section('content')
<form method="POST" action="{{ route('operator.api-clients.store') }}" class="max-w-2xl space-y-6">
    @csrf
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="space-y-4">
            <label class="block text-sm"><span class="font-medium text-slate-700">Client name</span>
                <input name="name" value="{{ old('name') }}" required maxlength="120" placeholder="e.g. Dispatch system" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <fieldset>
                <legend class="text-sm font-medium text-slate-700">Scopes</legend>
                <div class="mt-2 space-y-2 text-sm">
                    @foreach ($scopes as $scope)
                        <label class="flex items-start gap-2">
                            <input type="checkbox" name="scopes[]" value="{{ $scope }}" @checked(in_array($scope, old('scopes', []), true)) class="mt-0.5 rounded border-slate-300">
                            <span><code class="font-mono text-xs">{{ $scope }}</code><span class="block text-xs text-slate-500">{{ ['parcels.read' => 'Read parcel status and events', 'parcels.write' => 'Register parcels and import CSV batches', 'licence.read' => 'Read the operator licence position'][$scope] ?? '' }}</span></span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm"><span class="font-medium text-slate-700">Rate limit per minute</span>
                    <input name="rate_limit_per_minute" type="number" min="1" max="600" value="{{ old('rate_limit_per_minute', 60) }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </label>
                <label class="block text-sm"><span class="font-medium text-slate-700">Expires at <span class="text-slate-400">(optional)</span></span>
                    <input name="expires_at" type="date" value="{{ old('expires_at') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </label>
            </div>
        </div>
    </section>
    <div class="flex flex-wrap gap-3">
        <button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Create client</button>
        <a href="{{ route('operator.api-clients.index') }}" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
    </div>
</form>
@endsection
