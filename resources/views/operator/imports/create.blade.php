@extends('layouts.app')

@section('title', 'New CSV import')
@section('heading', 'Import parcels from CSV')

@section('content')
<div class="max-w-4xl space-y-6">
    <form method="POST" action="{{ route('operator.imports.store') }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        @csrf
        <label for="file" class="block text-sm font-medium text-slate-700">CSV file</label>
        <input id="file" name="file" type="file" accept=".csv,text/csv,text/plain" required class="mt-2 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        <p class="mt-2 text-xs text-slate-500">Maximum 2 MB and 2,000 data rows per file. The first row must be a header row.</p>
        <button type="submit" class="mt-4 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Upload and import</button>
    </form>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-sm font-semibold text-slate-900">Expected columns</h2>
        <p class="mt-1 text-xs text-slate-500">The default profile maps the columns below. District names are matched to Malawi districts; dates are parsed flexibly.</p>
        <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($columns as $column)
                <code class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-700">{{ $column }}</code>
            @endforeach
        </div>
        <h3 class="mt-6 text-sm font-semibold text-slate-900">Example</h3>
        <pre class="mt-2 overflow-x-auto rounded-lg bg-slate-900 p-3 text-[11px] leading-relaxed text-slate-200">client_ref,service_type,weight_kg,sender_name,sender_phone,receiver_name,receiver_phone,origin_district,destination_district,applied_tariff_mwk,registered_at,receiver_sms_consent
MKC-CSV-0001,standard,1.5,Thandiwe Banda,+265991000001,Peter Phiri,+265888000002,Lilongwe,Blantyre,4500,2026-12-20 09:30,1</pre>
    </section>
</div>
@endsection
