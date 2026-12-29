@extends('layouts.public')

@section('title', 'Privacy and data protection')

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-10">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-indigo-600">Privacy notice</p>
        <h1 class="mt-2 text-3xl font-bold text-slate-900">How DPCRIS protects your data</h1>
        <p class="mt-2 text-sm text-slate-500">Demo environment: operators, licences, deliveries and messages are mock data.</p>

        <div class="mt-8 space-y-8 text-sm leading-relaxed text-slate-700">
            <section>
                <h2 class="text-lg font-semibold text-slate-900">1. Data we process</h2>
                <p class="mt-2">DPCRIS processes parcel records (sender and receiver names, phone numbers, optional email addresses, route, weight, charges and status events), complaints you submit, and account details for operator and MACRA staff. Location is attached to a scan only when a field agent chooses to share it.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-slate-900">2. Data minimisation and masking</h2>
                <p class="mt-2">Public tracking shows the tracking number, route, operator and status timeline. Sender and receiver names, phone numbers and email addresses are masked by default. Full details are visible only after a one-time code sent to the registered contact is verified, and that access expires after 30 minutes on the device.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-slate-900">3. Encryption and access control</h2>
                <p class="mt-2">Contact details are encrypted at rest in the database and paired with keyed hashes used for matching without revealing the underlying value. Staff access is role-based: operators only see their own organisation's records, and MACRA access to individual parcel records is logged in the audit trail.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-slate-900">4. Notifications and consent</h2>
                <p class="mt-2">Status notifications are sent only on channels for which consent was captured at registration or updated later. Consent choices are stored per parcel and contact. In this demo environment, delivery of SMS, WhatsApp and email is simulated and logged.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-slate-900">5. Retention and anonymisation</h2>
                <p class="mt-2">Parcel and complaint records are kept for the regulatory retention period (three years in the current configuration). After that window, personal fields are anonymised in place while aggregate statistics are preserved. Expired verification sessions, old notification payloads and stale idempotency keys are purged. Operators can request erasure where no regulatory retention duty applies.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-slate-900">6. Offline field devices</h2>
                <p class="mt-2">The field agent PWA stores unsynced captures in an encrypted local outbox using AES-GCM with a key derived from the agent's device passphrase. Queued data is removed from the device as soon as the server accepts it.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-slate-900">7. Integrity and accountability</h2>
                <p class="mt-2">Parcel events and audit records are hash-chained so tampering can be detected. The regulator can verify the chains from the audit page at any time.</p>
            </section>

            <section>
                <h2 class="text-lg font-semibold text-slate-900">8. Your rights</h2>
                <p class="mt-2">You may request access to, correction of, or erasure of your personal data, or object to processing, by lodging a complaint through the public portal and marking it as a data protection request. The production MACRA data-protection contact is configured by the platform administrator.</p>
            </section>
        </div>
    </div>
</div>
@endsection
