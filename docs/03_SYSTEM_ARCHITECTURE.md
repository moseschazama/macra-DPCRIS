# System Architecture - DPCRIS

- **Version:** 1.0 implementation baseline (29 December 2026)
- **Owner:** Lead Engineer
- **Status:** In force. The ToR is received and the five layers below match the built system. Requirement-level status is in `02_REQUIREMENTS_TRACEABILITY_MATRIX.md`.
- **Related:** `02_REQUIREMENTS_TRACEABILITY_MATRIX.md`, `04_DATABASE_DESIGN.md`, `05_API_SPECIFICATION.md`, `06_SECURITY_PLAN.md`.

## 1. Architectural drivers
1. **Regulatory correctness over visual polish:** every parcel state, tariff comparison and alert must be reproducible from stored evidence.
2. **Tenant isolation:** commercial operators must never see each other's data; MACRA sees everything under audit.
3. **Offline-first capture:** field agents must register and update parcels with no connectivity, without data loss or duplication.
4. **Event-driven truth:** status is derived from an append-only event history, not overwritten.
5. **Explainability:** risk scores and alerts carry explicit reasons, rule versions and inputs; humans decide.
6. **Demonstrable within the deadline:** a modular monolith with mock external connectors and simulated notification drivers.
7. **Deployability and handover:** container-ready, environment-separated, documented, with backup/restore routines and running costs.

## 2. System context

```
 Sender / Receiver            Courier field agent             Courier operator staff
 (PWA/consumer)               (PWA/Capture app)               (Operator portal)
        |                             |                               |
        | tracking, consent,          | register parcels, scan,       | branches, agents, tariffs,
        | complaints, feedback        | offline events, sync          | service standards, own parcels
        v                             v                               v
 +-------------------------------------------------------------------------------------+
 |                                   DPCRIS (Laravel 13)                                |
 |  Layer 4 Connect   |   Layer 1 Capture API   |   Layer 2 Engine   |   Layer 5 Response |
 |  tracking/alerts   |   offline sync          |   tenancy, parcels,|   command centre,  |
 |  chatbot, consent  |   QR/barcode            |   licensing, tariff|   KPIs, alerts,    |
 |  complaints        |                         |   standards, risk  |   compliance       |
 +-------------------------------------------------------------------------------------+
        ^                             ^                               ^
        |                             |                               |
   Notification gateways       External operator systems     MACRA officers (web + mobile inbox)
   SMS / WhatsApp / email      (versioned API, CSV import)   + Mock MACRA licensing connector
   [simulated in demo]         [API + CSV]                   [fixture-backed MOCK]
```

## 3. Layer and module blueprint

| Layer | Components | Provisional module |
|---|---|---|
| 1 Capture | Field-agent PWA (installable, offline queue, encrypted local storage, camera scanning, QR/barcode rendering), sync endpoint | M1 Field Capture & Offline Sync |
| 2 Engine | Parcels, append-only events, operators/branches/agents, licensing snapshots, tariff resolver, revenue records, service standard resolver/evaluator, risk engine, notification dispatcher, complaints, audit | M2 Parcel & Event Engine; M3 Identity, Tenancy & Access; M4 Licensing, Tariff & Revenue Assurance; M5 Service Standards & Risk Intelligence |
| 3 Bridge | `/api/v1` REST API, API clients + scopes + rate limits, CSV import pipeline, mock licensing connector | M6 Integration Bridge |
| 4 Connect | Public/verified tracking, consent management, notification channels, chatbot intent service, consumer PWA, complaints and evidence, satisfaction | M7 Consumer Connect |
| 5 Response | MACRA command-centre dashboard, operator scorecards, alert inbox, auto-trace, escalation (email + officer mobile inbox), evidence export, human override | M8 Regulatory Command Centre |

**Module count caveat:** this is the provisional eight-module map pending the ToR enumeration (TOR-PENDING-01).

## 4. Technology stack and status

| Concern | Proposed choice | Local status | Notes |
|---|---|---|---|
| Backend | Laravel 13 on PHP 8.4 | PHP 8.4.27 installed; Composer missing | Laravel 13.8 proven usable locally (AgriTech reference project) |
| Database | PostgreSQL 16 + PostGIS | Not installed; PHP `pdo_pgsql` missing | Target for deployment; SQLite for automated tests/fallback |
| Cache/queues | Redis + Laravel Queues | Redis/extension absent | `database` queue driver fallback; scheduler required |
| Web dashboards | Blade + Livewire + Tailwind CSS | Node/npm available | Server-rendered, low JS complexity; polling/SSE for live updates |
| API | Laravel REST + Sanctum tokens + hashed API keys | To install | OpenAPI 3.1 contract in `docs/openapi.yaml` |
| Capture/consumer app | PWA-first (service worker + IndexedDB + Web Crypto + camera QR scan) | Browser only | **Decision D2.** Flutter clients can reuse the same API if toolchain becomes available |
| AI/intelligence | Deterministic explanation engine in PHP; optional Python 3.13 analytics service | Python available | No external AI API required; no data leaves the platform |
| Notifications | Driver interface: log/simulated (demo), SMTP email (real if credentials), SMS/WhatsApp adapters | None configured | Clearly labelled simulated in demo |
| Licensing connector | Interface + fixture-backed mock MACRA connector | Local fixtures | Explicitly labelled MOCK |
| Containers (optional) | Docker Compose: nginx + php-fpm, queue, scheduler, postgres/postgis, redis | Docker not used (decision D3) | Optional production reference; lightweight local/demo path is `php artisan serve` + SQLite (approved 29 Dec 2026) |

## 5. Multi-tenancy model

- **Strategy:** shared database, shared schema, tenant key `operator_id` on every tenant-owned table (parcels, parcel_events, branches, agents, tariffs, service_standards, licences, routes, complaints, compliance_alerts, revenue_records, notifications, api_clients, import_runs, sync_batches).
- **Enforcement layers:**
  1. Authentication resolves an actor with `actor_type` and optional `operator_id`.
  2. `BelongsToOperator` trait applies a global query scope for operator-bound actors. There is no request-controlled bypass.
  3. Route model binding and API resource resolution occur inside the scope, so cross-tenant IDs behave as "not found" (404) rather than leaking existence.
  4. Policies check `operator_id` equality and role permissions for every write.
  5. MACRA roles run cross-tenant queries only through dedicated, audited service methods (`CrossTenantReadService`) that record an audit event with actor, purpose (endpoint) and record counts.
  6. API clients are bound to exactly one operator; CSV imports and sync batches inherit that operator.
- **Database support:** composite indexes lead with `operator_id`; unique constraints that must be global (tracking number) remain global; event idempotency key is unique within operator.
- **Verification:** dedicated tenant-isolation tests (T-TEN-01..03) for web, API, CSV and sync paths.

## 6. Parcel lifecycle: event-sourced tracking

### 6.1 Entities
- **Parcel:** identity, tenant, parties (encrypted contact details), route, service type, weight and band, tariff applied/expected, licence snapshot reference, commitment due time, current status projection, timestamps.
- **Parcel event:** append-only row: `id`, `parcel_id`, `operator_id`, `client_event_id` (UUID from device/API, unique), `type` in `registered|dispatched|in_transit|arrived|collected|exception|cancelled|returned`, `occurred_at` (source timestamp, preserved), `received_at` (server), `actor_type`, `agent_id`, `branch_id`, `district_id`, geo point (nullable), `source` (`mobile_offline|mobile_online|api|dashboard|csv`), `payload` JSON, `sequence` (server-assigned per parcel), `prev_hash`, `hash`.

### 6.2 Rules
- Events are never updated or deleted (except via controlled retention for payload minimisation; the audit chain preserves integrity metadata).
- `sequence` is assigned inside a transaction with a per-parcel row lock; it defines server ordering. `occurred_at` defines real-world ordering.
- The parcel's `status`, `status_updated_at`, `last_event_id`, `delivered_at` are a **projection recomputed from the event set** (ordered by `occurred_at`, `sequence`) on every accepted event. Projection is derivable at any time (`parcels:rebuild-projections`).
- `client_event_id` makes ingestion idempotent: a repeated submission returns `duplicate` with the existing server event reference and changes nothing.
- Event hash: `hash = SHA-256(prev_hash || canonical_json(event fields))`; `prev_hash` = hash of the previous event for the same parcel (or a fixed genesis constant). This provides per-parcel tamper evidence in addition to the global audit chain.
- Late-arriving offline events (e.g., an `arrived` captured before a `dispatched` that synced first) are accepted; the projection uses chronological order so the final state is correct; an audit note is recorded if server arrival order differs materially from occurred order.
- Lifecycle validity: the engine accepts standard transitions and records anomalies as warnings/alerts rather than silently dropping legitimate field captures. Strict transition enforcement is configurable; the default for the competition build is "accept, project chronologically, flag anomalies" to avoid offline data loss.

### 6.3 Offline identity and QR/barcode (ADR-004)
- Offline registration generates a client UUID (`client_parcel_uuid`) on the device and a local label containing QR payload `DPCRIS:PARcel:<client_uuid>` and a Code128 barcode of the same value.
- On sync the server creates the authoritative parcel with a system-generated tracking number (format `DP-YYYY-NNNNNN`, configurable) and returns it; the device replaces the provisional label value and can reprint.
- Online registrations receive the tracking number immediately.
- Scanning resolves either a tracking number or a client UUID (scoped to the scanning agent's operator).
- Rationale: "system-generated IDs" remain server-authoritative, while offline agents can still label and scan immediately without collision risk.

## 7. Offline synchronisation protocol

```
Device (PWA)                                   Server (/api/v1/sync/events)
------------                                   -----------------------------
Capture event -> append to encrypted
local queue (client_event_id, payload,
occurred_at, device_id, sequence)
        |
        | connectivity returns / background sync
        v
POST batch {batch_id, device_id, events[]} --->  authenticate agent + device
        |                                        validate each event
        |                                        per event transaction:
        |                                          if client_event_id exists -> duplicate
        |                                          else append event + update projection
        |                                          + audit + schedule evaluations
        v
205/200 {results:[{client_event_id,
        status: accepted|duplicate|rejected,
        server_event_id, sequence, reason?}]}
        |
        v
accepted/duplicate -> mark local item synced (keep receipt)
retryable error (network/5xx/429) -> keep queued, exponential backoff + jitter
permanent error (validation/auth) -> mark needs_attention, show to agent, never discard
```

Client rules:
- Queue persists across reloads (IndexedDB), stores minimal PII, encrypted with Web Crypto (AES-GCM key derived from agent passphrase, stored non-exportably where the browser permits).
- Batch size configurable (default 50); retry with backoff (e.g., 2s, 5s, 15s, 60s, max 15 min) and manual "Sync now".
- Duplicate prevention is server-authoritative; the client may send an item twice safely.
- A sync batch record is stored server-side (`sync_batches`) with counts and outcomes for support.

## 8. Compliance and regulatory logic

### 8.1 Licensing snapshots
- `LicensingConnector` interface; `MockMacraLicensingConnector` returns fixtures for operators with status `valid|expired|suspended|revoked`.
- `licensing:sync` job/command pulls records, upserts by `(source, external_ref)` so no duplicates are created, and appends `operator_licences` snapshots (status, valid_from, valid_to, fetched_at, payload hash).
- At parcel registration the current licence state is captured as an immutable `parcel_licence_snapshots` record linked to the parcel.
- Invalid/suspended/expired licence at registration raises a compliance alert (`licence_invalid`) with the snapshot evidence. Blocking registration is a configurable policy, default **off** (record and alert).

### 8.2 Tariff enforcement
- `TariffResolver` selects the tariff applicable on the service date: operator + route (or default route scope) + service type + weight band + `effective_from <= date < effective_to` (open-ended allowed), latest version wins.
- On registration, expected tariff is computed and stored beside the applied tariff. Mismatch raises a `tariff_mismatch` flag/alert with both values and the tariff row used.
- Tariffs are normally approved by MACRA; the schema supports `approval_ref` and `approved_at`. Unapproved tariffs can be flagged (`tariff_unapproved`).
- Weight bands are configurable; default band examples are labelled as configuration, not statutory values.

### 8.3 Revenue assurance and fees
- `revenue_records`: per parcel, tariff expected, tariff applied, amount collected/declared, balance, currency MWK, status (`balanced|underpaid|overpaid|unverified`).
- `fee_assessments`: one row per operator and period with the fee basis, rate, base amount, assessed, paid and outstanding amounts, due date, payment status and reference.
- `fee_assessment_events`: append-only ledger of assessment, payment and waiver entries with actor and note.
- `revenue_declarations`: what the operator declares for the period (parcels and revenue MWK).
- `reconciliation_exceptions`: typed findings (missing declaration, volume variance, revenue variance, omitted transaction, duplicate transaction, tariff exception, unpaid fee) with severity, fingerprint, review status and note.
- `RevenueAssuranceService` is the only writer. `assessFee` and `recordPayment` are idempotent: a repeat run keeps paid amounts, and a repeated payment reference is recorded once. `reconcile` raises each finding once by fingerprint.
- The fee rate lives in Setting `fees.assessment_rate` (default 2% of recorded charges, taken from the dataset). Changing the rate never re-prices a closed assessment.
- QR labels: `ParcelLabelService` builds a public tracking link and a QR matrix through the built-in `QrCode` encoder (no external library). The printable label route renders it as inline SVG, and the agent API returns the matrix for the app.
- Report export: `ReportExporter` builds CSV and PDF from the same figures as the report pages, and `PdfDocument` writes a plain A4 PDF without a Composer package.

### 8.4 Service standards engine
- `service_standards` rows: scope (operator or platform default), route (nullable = all), service type, `commitment_hours`, `basis` (`registered_at|dispatched_at`), `at_risk_ratio` (0-1), `stale_after_hours`, `auto_trace_after_hours`, `escalate_after_hours`, `severe_ratio`, effective dates, active flag. Managed code-free in the operator/MACRA admin UI with policy checks.
- Commitment due time = basis timestamp + `commitment_hours` (calendar hours; business-calendar support is a documented extension).
- States: `on_time` (delivered/collected by due time), `at_risk` (undelivered, before due time, but past configured warning threshold or stale with no movement), `delayed` (past due time undelivered, or delivered after due time).
- The evaluator runs on a schedule and on every accepted event for affected parcels; results are stored as `service_standard_evaluations` (or fields on the parcel + alert records) with the standard row used.

### 8.5 Explainable risk engine (rules-first)
Score 0-100, weighted sum of independent, configurable rules, each contributing a reason with evidence:
| Rule | Signal | Example default (CONFIGURABLE) |
|---|---|---|
| R1 time-to-commitment | elapsed / commitment | weight 35; full contribution at >= 100% |
| R2 stale movement | hours since last event | weight 25; contributes after `stale_after_hours` |
| R3 missing milestone | expected next event not seen (e.g., no dispatch within X h of registration) | weight 20 |
| R4 route history | share of late deliveries on same route/service in lookback window | weight 10 (only if >= N parcels exist) |
| R5 exception/hold events | open exception or failed delivery attempt | weight 10 |
- Output stored in `risk_assessments`: score, band (`low|medium|high|critical`), rule version, inputs hash, reasons JSON (`code`, `label`, `contribution`, `evidence`), evaluated_at.
- No external ML service is required. Optional Python service can consume the same features and must write explanations in the same schema.
- AI/automation action logging: every automated evaluation/trace/escalation writes an `ai_actions` row (rule_version, input hash, output, explanation) and an `audit_logs` entry.

### 8.6 Alerting, auto-trace and human escalation
```
Evaluator (scheduled every N minutes + on event)
  -> compute state + risk
  -> dedupe per (parcel, rule, window)
  -> risk/at-risk: alert + notify operator (auto-trace request)
  -> delayed beyond auto_trace_after_hours: open/or update trace request, alert
  -> severe (ratio or escalate_after_hours): severity high/critical
       -> email MACRA officers (queued mail; logged in notifications)
       -> officer mobile inbox (API feed consumed by officer app)
       -> alert appears in MACRA command centre
  -> officer action: acknowledge / request info / escalate / override (reason mandatory)
       -> recorded in alert_actions, audit_logs, ai_actions.human_decision
```
- Every alert shows: parcel, operator, rule, current state, reasons with numbers, evidence links (events, tariff, licence snapshot), recommended action, threshold configuration, and rule version.
- Dedupe and cooldown prevent alert storms. Resolved/overridden alerts remain for audit.

## 9. Consumer connect design

- **Tracking:** public lookup by tracking number returns masked status/timeline; personal details (full contacts, evidence, exact addresses) require identity verification.
- **Identity verification for tracking/chatbot:** match tracking number + a secret the requester should know: receiver/sender phone (last 4 digits) or a one-time code (OTP) sent to the registered phone/email. Demo uses a simulated OTP delivery and logs it as simulated. Three failed attempts trigger throttling/lockout window. Verification session short-lived and bound to the parcel.
- **Chatbot:** intent routing (`track`, `delay_reason`, `complaint_help`, `consent_help`, `human_handoff`) in English and Chichewa keyword patterns; answers are generated only from backend tracking data/FAQ templates. No free-form model output is trusted for facts. Every query and answer is logged in `ai_actions` with verification state.
- **Consent:** per customer/parcel/channel opt-in captured with source, timestamp, evidence; notifications check consent before dispatch; revocation immediate.
- **Notifications:** outbox via `notifications` table + queued `SendNotification` job; channels `sms`, `whatsapp`, `email`; drivers `log` (default demo) and `smtp` (real email when configured). Triggers: arrival (`arrived`), collection (`collected`), optionally other status changes if consented.
- **Complaints:** create (category, description, parcel reference optional), attach evidence (images/PDF, size/type limits, stored outside web root with random names and SHA-256), track status, investigation notes, resolution, satisfaction rating 1-5.

## 10. Regulatory command centre
- Live dashboard with: parcels registered today/period, on-time %, at-risk count, delayed count, open alerts by severity, complaint volumes and avg resolution time, licence status by operator, notification success counts, recent events stream. Values come from database queries only; no fabricated metrics.
- Operator performance scorecard: on-time delivery %, average delay, tracking completeness (required milestone events recorded / expected), complaint rate per 1,000 parcels, tariff mismatch count, licence status, avg complaint resolution time. Each metric shows definition and denominator.
- Trends and views filterable by period, district, operator, service type.
- Geography (PostGIS): district parcel flows and delay hotspots when enabled; otherwise a table-based district view (no fake map).
- Evidence export: complaint bundle (JSON + CSV + evidence file manifest with hashes) generated by a queued job and downloadable through a signed, audited route.

## 11. Application structure (modular monolith)

```
app/
  Models/                      # Eloquent models (tenant-scoped traits)
  Policies/                    # RBAC + tenant policies
  Http/
    Controllers/Api/V1/        # Agent sync, operator API, consumer API, MACRA API
    Controllers/Web/           # Operator portal, MACRA command centre, consumer portal
    Middleware/                # actor context, scopes, rate limits, MFA enforcement
    Resources/                 # API resources (mask PII by role)
  Livewire/                    # Dashboards, forms (if Livewire approved)
  Services/
    Parcels/                   # ParcelRegistrationService, ParcelEventService, SyncService, ProjectionService, TrackingNumberGenerator
    Tenancy/                   # ActorContext, CrossTenantReadService
    Licensing/                 # LicensingService, MockMacraLicensingConnector
    Tariffs/                   # TariffResolver, TariffComplianceService
    Revenue/                   # RevenueAssuranceService
    Standards/                 # ServiceStandardResolver, ServiceStandardEvaluator
    Risk/                      # DelayRiskEngine, RuleSet, ExplanationBuilder
    Compliance/                # AlertService, TraceService, EscalationService
    Notifications/             # NotificationDispatcher + Drivers (Log, Smtp, Sms, WhatsApp)
    Complaints/                # ComplaintService, EvidenceService
    Chat/                      # IntentRouter, IdentityVerificationService, ResponseBuilder
    Audit/                     # AuditLogger, AuditChainVerifier, AiActionLogger
    Privacy/                   # RetentionService, Anonymiser
    Integration/               # CsvImporter, ImportMapper, ApiClientService
  Jobs/                        # EvaluateServiceStandards, SendNotification, SyncLicences, BuildEvidenceExport, RetentionRun
  Console/Commands/            # audit:verify, parcels:rebuild-projections, licensing:sync, standards:evaluate, privacy:anonymise
database/migrations, seeders   # versioned migrations only
resources/views, js, css       # Blade/Livewire + PWA assets
tests/Unit, tests/Feature      # PHPUnit 12
deploy/                        # docker, nginx, compose, backup/restore scripts
docs/                          # this pack, openapi.yaml, guides, handover
```

## 12. Architecture decision records (summary)

| ADR | Decision | Rationale | Status |
|---|---|---|---|
| ADR-001 | Modular monolith (Laravel 13) with clean service boundaries, not microservices | One team, 12 days, simpler transactions and deployment; modules still separable | Proposed |
| ADR-002 | Shared-schema multi-tenancy with `operator_id` and scoped resolution | Simple to verify, strong isolation testability, fits Laravel patterns | Proposed |
| ADR-003 | Append-only parcel events + derived projection | Regulatory traceability, offline tolerance, tamper evidence | Proposed |
| ADR-004 | Offline client UUID as provisional identity; server-issued tracking number on sync | Server-authoritative IDs without offline collisions | Proposed |
| ADR-005 | PWA-first capture and consumer apps; API-first for future Flutter clients | Flutter unavailable locally; deadline 10 Jan; approved 29 Dec 2026 | **Approved (D2)** |
| ADR-006 | Rules-first explainable risk engine in PHP; optional Python analytics | Deterministic, auditable, no external AI dependency | Proposed |
| ADR-007 | Notification driver abstraction with log/simulated default; SMTP real when configured | Honest simulation, testable, provider-ready | Proposed |
| ADR-008 | PostgreSQL + PostGIS as the production database; SQLite for local development, automated tests and the lightweight demo path (no Docker locally) | pdo_pgsql absent locally; SQLite keeps setup lightweight; SQL kept portable, PostGIS isolated to geo features; PostgreSQL parity exercised in the CI job | **Approved (D3) - lightweight route** |
| ADR-009 | Blade + Livewire + Tailwind for web surfaces | Fast server-rendered dashboards, no separate SPA build, good enough live updates via polling/SSE | Proposed |
| ADR-010 | Hash-chained audit log + hash-chained parcel events + AI action log | Tamper evidence for logins, data changes, AI actions | Proposed |
| ADR-011 | Mock licensing connector behind an interface with fixture data | Advert requires a mock connector; swaps for real connector later | Proposed |
| ADR-012 | Queue: database driver locally, Redis in deployment; scheduler drives evaluations | No Redis extension locally; same code path | Proposed |

## 13. Deployment architecture (target)

```
Internet --HTTPS(443)--> [Reverse proxy / nginx + TLS] --> php-fpm app (Laravel)
                                     |                        |
                                     |                        +--> PostgreSQL 16 + PostGIS (private network)
                                     |                        +--> Redis (queue/cache, private)
                                     |                        +--> queue worker (same image)
                                     |                        +--> scheduler (same image)
                                     |                        +--> optional python-ai service (private)
                                     +--> static assets
Backups: nightly pg_dump + storage archive -> encrypted off-site target; restore script + documented drill.
Environments: local/dev, staging/demo, production. Separate .env, secrets never committed; debug off in prod; DB/Redis not published to the host in production.
Observability: structured app logs, audit log, failed-jobs table, health endpoint, uptime and disk alerts.
CI: lint (Pint), tests (SQLite + PostgreSQL service where available), asset build, container build; deploy job gated on tests.
```
**Local/lightweight operation (approved 29 December 2026):** the project runs locally and for the demonstration on SQLite with `php artisan serve` and the built Vite assets; **Docker is not required or used locally**. The container topology above is the optional production reference. A native deployment (nginx + php-fpm + PostgreSQL/PostGIS + Redis + supervisor/cron) is documented as the lightweight production alternative in the deployment guide. PostgreSQL parity is checked by the CI job; the deployment guide will state exactly what was and was not executed on this workstation (risk R02, vulnerability V-003).

## 14. Non-functional requirements

| Area | Target |
|---|---|
| Security | See `06_SECURITY_PLAN.md`; OWASP Top 10 controls; RBAC every endpoint; MFA for MACRA |
| Performance | Core list/detail endpoints < 500 ms at demo scale (tens of thousands of parcels); indexed tenant/status/date queries; pagination everywhere |
| Reliability | Idempotent writes; queued retries; DB transactions for event append + projection; failed-job visibility |
| Availability | Restart-safe containers; scheduled backups with tested restore |
| Privacy | Data minimisation, consent logging, retention/anonymisation job, masked public views |
| Accessibility | High-contrast, keyboard-navigable dashboards; large touch targets and plain language for field agents |
| Maintainability | Pint formatting, typed services, feature tests per module, OpenAPI contract maintained with routes |
| Observability | Audit trail, AI action log, sync receipts, import run reports, notification delivery status |

## 15. Risks inherent in this architecture
- PWA vs native Android/iOS acceptance (D2, risk R04).
- SQLite/PostgreSQL behavioural differences (JSON queries, constraints, locking) - mitigate with PostgreSQL CI job when available and avoiding dialect-specific SQL outside PostGIS features (R03).
- Hash-chain tamper evidence is only as strong as DB access control; documented limitation and optional external anchoring.
- Rules-first AI is not machine learning; it is explainable and configurable, and is presented honestly as a deterministic risk engine.

## 16. Open architecture questions for the ToR
1. Exact names/scope of the eight core modules.
2. Prescribed API endpoints, auth mechanism and payload field names.
3. Whether the officer escalation app must be native Android and whether push notifications are required (our default: API-backed officer inbox + email).
4. Whether PostGIS/district maps are expected or optional.
5. Required deployment target (MACRA cloud/on-premise) and any data residency constraints.
