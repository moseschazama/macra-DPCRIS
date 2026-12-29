@extends('layouts.public')

@section('title', 'API documentation')

@section('content')
<div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600">Developer reference</p>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">DPCRIS API</h1>
        <p class="mt-2 max-w-3xl text-sm text-slate-600">
            Three integration surfaces on one versioned API: the operator connector (<code class="rounded bg-slate-100 px-1.5 py-0.5">/api/v1/connector/*</code>, authenticated with an API key and secret), agent endpoints (<code class="rounded bg-slate-100 px-1.5 py-0.5">/api/v1/agent/*</code>, Sanctum bearer token) and public services (rate-limited, no key). The full OpenAPI 3 description is rendered below.
        </p>
    </div>

    <div id="swagger-ui" class="overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
        <p class="p-4 text-sm text-slate-500">Loading API reference…</p>
    </div>
</div>
@endsection

@push('head')
    <link rel="stylesheet" href="/vendor/swagger/swagger-ui.css">
@endpush

@push('scripts')
    <script src="/vendor/swagger/swagger-ui-bundle.js"></script>
    <script>
        window.addEventListener('load', function () {
            if (window.SwaggerUIBundle) {
                window.SwaggerUIBundle({
                    url: '/openapi.yaml',
                    dom_id: '#swagger-ui',
                    deepLinking: true,
                    docExpansion: 'list',
                    defaultModelsExpandDepth: -1,
                });
            } else {
                document.getElementById('swagger-ui').innerHTML = '<p class="p-4 text-sm text-rose-600">Could not load the API reference assets.</p>';
            }
        });
    </script>
@endpush
