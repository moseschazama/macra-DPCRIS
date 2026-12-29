@extends('layouts.app')

@section('title', 'API clients')
@section('heading', 'API clients')

@section('content')
<div class="space-y-5">
    @if (session('api_client_credentials'))
        @php $creds = session('api_client_credentials'); @endphp
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Copy these credentials now — the secret is shown only once.</p>
            <p class="mt-1 text-xs">Client: {{ $creds['client'] ?? '' }}</p>
            <dl class="mt-3 grid gap-2 sm:grid-cols-2">
                <div class="rounded-lg border border-amber-200 bg-white p-3"><dt class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">X-API-Key</dt><dd class="mt-1 break-all font-mono text-xs">{{ $creds['key_id'] }}</dd></div>
                <div class="rounded-lg border border-amber-200 bg-white p-3"><dt class="text-[11px] font-semibold uppercase tracking-wider text-amber-700">X-API-Secret</dt><dd class="mt-1 break-all font-mono text-xs">{{ $creds['secret'] }}</dd></div>
            </dl>
            <p class="mt-3 text-xs">Send both headers to <code class="rounded bg-white px-1 py-0.5">/api/v1/connector/*</code>. The secret is stored hashed and cannot be retrieved again.</p>
        </div>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-600">Scoped credentials for your operator's systems (dispatch, ERP, e-commerce) to register parcels and sync events through the connector API.</p>
        <a href="{{ route('operator.api-clients.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">New API client</a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Key ID</th>
                        <th class="px-4 py-3">Scopes</th>
                        <th class="px-4 py-3">Rate limit</th>
                        <th class="px-4 py-3">Last used</th>
                        <th class="px-4 py-3">Expires</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($clients as $client)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $client->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $client->key_id }}</td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-1">
                                    @foreach ($client->scopes ?? [] as $scope)
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">{{ $scope }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $client->rate_limit_per_minute }}/min</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $client->last_used_at?->format('d M Y H:i') ?? 'Never' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $client->expires_at?->toDateString() ?? 'No expiry' }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $client->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst($client->status) }}</span></td>
                            <td class="px-4 py-3 text-right">
                                @if ($client->status === 'active')
                                    <form method="POST" action="{{ route('operator.api-clients.revoke', $client) }}" onsubmit="return confirm('Revoke this API client? Integrations using it will stop working immediately.')">
                                        @csrf
                                        <button type="submit" class="rounded-md border border-rose-300 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-50">Revoke</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No API clients yet. Create one to connect your systems.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
