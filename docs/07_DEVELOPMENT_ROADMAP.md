# Development Roadmap – DPCRIS

- **Updated:** 29 December 2026
- **Owner:** Project Lead with the engineering team
- **Baseline:** Terms of Reference, `TRACK 1 WORKFLOW.pdf` (layer schedules P1-01 to X-10) and this repository.
- **How to read this page:** "Done" means the code path exists and is reachable. It does not mean a judge has accepted it. Per-item evidence is in `02_REQUIREMENTS_TRACEABILITY_MATRIX.md`.

## 1. Where the build stands

| Phase | Scope | Status |
|---|---|---|
| 0 | Discovery, architecture, data model, security plan | Done (documents in `docs/`) |
| 1 | Identity, roles, permissions, MFA, tenancy, audit hash chain | Done |
| 2 | Parcel and event engine, tracking numbers, immutable history, QR payload design | Done, except QR label output |
| 3 | Tariffs, service standards, risk engine, compliance monitoring, alerts, automatic traces | Done |
| 4 | Public tracking, one-time-code verification, chatbot, complaints, satisfaction survey, consent | Done |
| 5 | Operator portal: parcels, events, alerts, traces, complaints, tariffs, standards, licence, devices, API clients, users, imports, reports, network | Done |
| 6 | MACRA command centre: dashboard, operators, licences, parcels, alerts, traces, tariffs, standards, complaints, audit, users, settings, reports, intelligence | Done, without export or corrective actions |
| 7 | Integration bridge: connector API, CSV import, API keys and scopes, mock licensing connector | Done, one CSV profile only |
| 8 | Field capture: agent PWA with encrypted outbox; one Flutter app for Android and iOS with customer and agent roles | Done, with the gaps listed below |
| 9 | Notification engine: SMS, WhatsApp, email adapters, retries, consent, operator and regulator notices | Done (simulated gateways) |
| 10 | Documents and handover pack | Partial: SSP draft, API reference, no operator guide pack, no OpenAPI file |

Automated checks at this date: `php artisan test` passes (34 tests); `vendor/bin/pint --test` passes; `flutter analyze` clean; `flutter test` 4 tests pass; `flutter build apk --debug` succeeds.

## 2. Open work, in priority order

### Priority 1 – revenue, fees and reconciliation (closed)

Done: `FeeAssessment`, `FeeAssessmentEvent`, `RevenueDeclaration` and `ReconciliationException` models and tables; `RevenueAssuranceService` for assessment, payments, declarations, reconciliation, officer review and the period overview; `/macra/revenue` screens; 8 tests in `RevenueAssuranceTest`.

Open: feed revenue and fee indicators into the risk score and the alert engine; add a file import for fee and revenue records; add a corrective action record with a due date.

Exit evidence: seeded matching, omitted, duplicated and variance cases reproduce in the UI and in a test. This holds today.

### Priority 2 – report export and evidence (mostly closed)

Done: CSV and PDF export for the MACRA and operator report pages, with a period selector and download buttons; `ReportExporter` plus a built-in `PdfDocument` writer; 4 tests in `ReportExportTest`.

Open: parcel evidence export for complaints and enforcement, with an audit entry for each export.

Exit evidence: an exported file matches the on-screen figures. This holds today.

### Priority 3 – capture completeness

Done: QR payload and a printable label per parcel (server side) with a scan-resolvable public identifier; the agent app shows the same QR code.

Open:
1. Tariffs in agent bootstrap, shown before the charge is entered, available offline.
2. Collector name on the `collected` event; failed delivery, return and cancellation reasons.
3. Proof-of-delivery evidence: photo capture, stored through the evidence service.

Exit evidence: a label scans back to the same parcel; an offline charge matches the approved tariff. The first part holds; the second needs work.

### Priority 4 – mobile app and officer alerts

1. Add a MACRA officer role to `flutter/dpcris` with MFA sign-in, an alert inbox, acknowledge and assign.
2. Add consent management, notification inbox, chatbot and cached last-known status for customers.
3. Encrypt the agent outbox on the device and add an idle lock.
4. Build and test the iOS target on a device or simulator.

Exit evidence: an officer acknowledges an alert on the phone and the web command centre shows the same state.

### Priority 5 – integration and documentation

1. Second CSV mapping profile for the second operator format in the dataset; test both.
2. One integration monitor page: last success, failures and rejected rows per feed.
3. OpenAPI 3 file served with `/api-docs`.
4. Operator quick-start and step-by-step guides, plus in-app help in the mobile app.
5. Load profile: 10,000 parcel records in one run with reported latency and error count.
6. Backup and restore procedure, tested once, with record counts verified.
7. Final System Security Plan review against the ToR topic list.

## 3. Demonstration script target

The Grand Final script in the ToR has 14 steps. Ready now: offline capture and sync, arrival and collection alerts, verified chatbot, automatic trace for a minor delay, serious-delay alert, complaint flow with operator response, revenue and fee reconciliation, integrated report export, parcel QR label, tenant isolation and audit walkthrough. Partial: two-format integration, officer assignment, fee notices and evidence export. Missing: corrective action with before/after performance.

Closing the corrective action record and fee notices makes steps 8 and 11 demonstrable.

## 4. Working agreements

- Every change needs a test or a demonstrated path; no screen ships without a backend.
- No invented prices, courier availability or delivery commitments. Only approved tariffs and stored records.
- Keep the modular monolith. Add a module boundary before considering a separate service.
- Keep secrets in `.env`; never commit keys or tokens.
