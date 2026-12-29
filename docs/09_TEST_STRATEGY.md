# Test Strategy - DPCRIS

- **Version:** 0.1 planning baseline (29 December 2026)
- **Owner:** QA Engineer
- **Independence rule:** QA verifies; it does not accept "it works" from another contributor without executing a test or inspecting evidence. Every requirement marked Verified in the RTM must reference a test ID and evidence.

## 1. Objectives
1. Prove end-to-end operation across all five layers, from an offline parcel registration to a MACRA alert, human disposition and evidence export.
2. Prove the mandatory security controls actually function (tenant isolation, RBAC every endpoint, MFA, rate limits, validation, audit integrity, upload safety).
3. Prove offline synchronisation is lossless and duplicate-safe.
4. Prove regulatory logic (effective-dated tariffs, licence snapshots, service standards, risk scoring, alert dedupe, escalation, human override) is correct and explainable.
5. Provide the acceptance evidence for the handover framework (AD-DEL-06).

## 2. Scope
In scope: Laravel web/API, field PWA (offline + sync), consumer PWA, officer inbox, CSV importer, mock licensing connector, notification simulation, scheduled jobs/commands, database migrations/constraints, audit chain, deployment scripts (what can be executed), backup/restore procedure.

Out of scope: real SMS/WhatsApp gateways, real MACRA licensing system, app-store builds, load testing at national scale (a modest performance sanity test is included).

## 3. Test levels and tooling

| Level | What | Tools | Environment |
|---|---|---|---|
| Unit | Rule engine, tariff resolver, standard resolver, projection, hash canonicalisation, TOTP, verification, validators, CSV mapping | PHPUnit 12 (Laravel test case, pure unit tests) | Local, SQLite in-memory |
| Feature / API | Every endpoint: auth, status, validation, JSON shape, policies, rate limits, idempotency, tenant isolation | PHPUnit + Laravel HTTP tests | SQLite in-memory for speed; PostgreSQL + PostGIS job when available |
| Integration | Sync pipeline, CSV import job, licensing sync, notification outbox, scheduled evaluator, alert/escalation pipeline | PHPUnit feature tests with `Queue::fake`/`Mail::fake` and real job runs | SQLite; PostgreSQL job for parity |
| End-to-end UI | Login, register parcel, scan, offline queue, sync, tracking verification, complaint upload, dashboard/alert actions | Playwright (Node is installed; install as dev dependency) or scripted manual test with screenshots | Running app in browser; mobile viewport for field flows |
| Security | RBAC per route, IDOR/tenant, auth throttling, MFA bypass, XSS/CSRF, upload abuse, audit tamper, headers, rate limits, secret scan, dependency audit | PHPUnit security tests + OWASP ZAP baseline if available + manual checks | Local/staging |
| Offline | Airplane-mode capture, reload persistence, reconnection sync, duplicate resend, rejected-event retention, multi-device ordering | Playwright/browser devtools + server assertions | Running app, network toggled |
| Performance sanity | Seeded 10,000 parcels / 50,000 events: list endpoints, overview KPI, evaluator runtime within documented targets | Artisan seed command + timing script | SQLite or PostgreSQL |
| Recovery | Backup -> wipe -> restore -> verify row counts, audit chain, evidence files | Backup/restore scripts | Local/demo host |
| UAT | Acceptance scenarios below executed by someone other than the implementer | Manual script + evidence | Demo environment |

**PostgreSQL parity:** because local development defaults to SQLite, a CI job with PostgreSQL (+ PostGIS image) is required before release; migration, constraint, JSON and locking tests run there. If unavailable, the release note lists it as an unmet verification (risk R14).

## 4. Test data
- Synthetic fixtures only: no real personal data. Names/phone numbers clearly fictitious (e.g. `+26599 000 0001`).
- `MockDataSeeder` creates: two courier operators (Mock Courier A, Mock Courier B) with branches, agents, routes (Blantyre-Lilongwe, Lilongwe-Mzuzu, Blantyre-Zomba), weight bands, effective-dated tariffs, service standards, licences in valid/expired/suspended states; parcels in on-time/at-risk/delayed states.
- Data is labelled MOCK in UI where displayed. Tests create their own isolated data via factories; no test depends on seeded demo data.
- A dedicated test for "no fabricated metrics": overview KPIs equal counts computed from the test database (T-REP-01).

## 5. Mandatory acceptance scenarios

| # | Scenario (from brief) | Test IDs | Steps | Expected result |
|---|---|---|---|---|
| 1 | Register a parcel while connected | T-LIFE-01 | Agent logs in online, registers parcel with sender/receiver and consents | Parcel created with server tracking no, QR payload, licence snapshot, expected tariff, commitment due date; event `registered` sequence 1; audit entries |
| 2 | Register a parcel while offline | T-SYNC-01 | In airplane mode, agent registers parcel | Parcel saved in encrypted local queue with client UUID; UI shows pending sync; no network call succeeds |
| 3 | Update status offline | T-SYNC-02 | Offline: dispatched, in_transit, arrived (and collected) | Events queued in order with original `occurred_at`; survives reload; status shown locally as pending |
| 4 | Reconnect and synchronise | T-SYNC-03 | Re-enable network / background sync | Batch posts; accepted results; server issues tracking no; projection computed chronologically; queue cleared; audit sync entry |
| 5 | Attempt duplicate synchronisation | T-SYNC-04 | Re-send same batch / same `client_event_id` | Server returns `duplicate` with original event refs; no new rows; counts unchanged; audit unchanged except batch receipt |
| 6 | Verify event history remains correct | T-SYNC-05 | Inspect parcel timeline and sequence | One event per real capture, correct types/timestamps/order, hash chain verifies, projection status correct (e.g. collected) |
| 7 | Unauthorised cross-operator access | T-TEN-01, T-TEN-02 | Operator B agent/admin requests Operator A parcel by ID/tracking/event sync/CSV reference | 404/403; no data in response; attempt does not alter data; no cross-tenant leak in lists/search; MACRA cross-tenant view still works and is audited |
| 8 | Access another customer's parcel | T-VERIFY-01 | Wrong contact details/OTP guesses; missing/expired tracking token; chatbot query | Generic failure, no PII; masked public view only; attempts limited/locked; token rejected after expiry; logs no PII |
| 9 | Delayed delivery alert | T-ALERT-01, T-ALERT-02 | Seed parcel past commitment / stale; run evaluator | Service state `delayed`, risk score with reasons/thresholds, alert with explanation, auto-trace opened; dedupe prevents duplicate alerts on re-run |
| 10 | Submit and investigate a complaint | T-COMP-01, T-COMP-02, T-COMP-03 | Consumer submits complaint with evidence, MACRA investigates, resolves, consumer rates | Complaint created, evidence stored safely; timeline of actions; resolution recorded; satisfaction saved; audit entries |
| 11 | MACRA regulatory reporting | T-REP-01, T-EXP-01 | Compare overview/operator scorecard/report with fixture counts; export complaint evidence | Every KPI equals direct DB query; scorecard denominators documented; export includes complaint, timeline, evidence manifest SHA-256; download audited |

### 5.1 Additional mandatory scenarios derived from the advert

| Area | Test IDs | Expected |
|---|---|---|
| QR/barcode generation and scanning | T-LIFE-02 | Label renders QR + Code128 for tracking no or client UUID; scan resolves correct parcel (operator-scoped); unknown code shows clean error |
| Lifecycle correctness | T-LIFE-03 | Allowed events project correctly; out-of-order offline events project by `occurred_at`; cancelled/returned terminal handling; event hash chain detects a tampered row |
| Effective-dated tariff enforcement | T-TAR-01, T-TAR-02 | Tariff effective on registration date selected (old vs new version boundary tests); applied != expected sets mismatch + alert; ambiguous/missing tariff produces explicit configuration error, not silent success |
| Licensing snapshots + mock sync | T-LIC-01, T-LIC-02 | Registration stores immutable licence snapshot (valid/expired/suspended); invalid licence raises alert; repeated sync upserts without duplicates; parcel records keep their original snapshot after a later licence change |
| Service standards configuration | T-STD-01 | Configurator can create/edit commitment by route + service type without code; resolution order works; changes are effective-dated and audited; invalid values rejected |
| on-time / at-risk / delayed states | T-STD-02 | Boundary tests at ratio, stale threshold and due time; delivered after due = delayed; states stored with evaluation inputs |
| Status notifications + consent | T-NOTIF-01, T-NOTIF-02 | Arrival/collection dispatch to consented channels only; revoked consent stops dispatch; unconsented contact gets nothing; simulated deliveries marked `simulated`; notification record created |
| Chatbot English and Chichewa | T-CHAT-01, T-CHAT-02 | Unverified query gets masked info + verification prompt, no PII; verified query answers from actual events with sources; EN and NY intents route correctly; fallback never invents; `ai_actions` logged |
| Explainable alerting and override | T-ALERT-03, T-ALERT-04 | Alert JSON contains reasons, thresholds, evidence, rule version; severe alert sends/logs email + appears in officer inbox; officer overrides with reason; override recorded in `alert_actions`, `ai_actions`, `audit_logs`; alert no longer open |
| Integration API + CSV | T-API-01, T-API-02, T-CSV-01, T-CSV-02 | Versioned endpoints authenticate API client, enforce scopes/rate limits, idempotency key replay; CSV with two different header layouts maps via mapping; invalid rows reported with row numbers; duplicates not re-created; import audit |
| RBAC every endpoint | T-RBAC-01..03 | Route-by-route matrix: each role reaches allowed routes, gets 403 on disallowed ones; unauthenticated gets 401; agent cannot call operator/MACRA endpoints; MACRA officer cannot write parcels |
| MFA for MACRA | T-MFA-01 | MACRA login without TOTP cannot access any MACRA/web route; wrong/replayed code rejected; recovery code single-use; audit entries |
| Encryption and secrets | T-CRYPTO-01, T-CRYPTO-02 | PII ciphertext in DB differs from plaintext and decrypts; password/token hashes not reversible; repo/logs contain no secrets; encrypted offline queue verified in browser storage; HTTPS/HSTS config reviewed |
| Consent logging and verification | T-CONSENT-01, T-VERIFY-01 | Consent rows carry source/time/evidence; latest consent wins; verification session flow as scenario 8 |
| Audit tamper evidence | T-AUDIT-01, T-AUDIT-02 | `audit:verify` passes on clean data; directly modifying an audit row makes verify fail at that row; parcel event tamper detected |
| Retention and anonymisation | T-RET-01 | Aged fixtures anonymised: names replaced, encrypted contacts cleared, evidence purged, non-PII retained; recent records untouched; audit summary written; legal hold respected |
| Security controls | T-SEC-01..06 | SQL injection payload treated as data; XSS payload escaped; CSRF token required; malicious/oversized/wrong-type upload rejected; rate limit 429 with Retry-After; headers present |
| Performance sanity | T-PERF-01 | Seeded scale: list/detail/overview within documented targets; evaluator completes within target |
| Backup and restore | T-DR-01 | Backup created, DB wiped, restored; row counts and audit verify pass; evidence checksum matches |
| End-to-end | T-E2E-01 | One scripted flow covering registration -> transit -> arrival -> notification -> delay alert -> auto-trace -> escalation -> officer override -> complaint -> export, all on real data |

## 6. Security test cases (minimum)

| ID | Case |
|---|---|
| T-RBAC-01 | Enumerate all routes; unauthenticated -> 401/redirect; each role tested against non-permitted routes -> 403 |
| T-RBAC-02 | API token abilities/scopes enforced; agent token on integration or MACRA endpoint rejected |
| T-RBAC-03 | Privilege escalation attempts (role/operator_id in request body, mass assignment) have no effect |
| T-TEN-01 | Cross-operator read/write attempts on web and API return 404/403 |
| T-TEN-02 | Lists, search, exports, CSV and sync never include another operator's records |
| T-TEN-03 | Cross-tenant MACRA access works only for MACRA roles and writes audit entries |
| T-MFA-01 | MFA enforcement, TOTP correctness against RFC 6238 vectors, replay rejection, recovery codes |
| T-SEC-01 | SQL injection payloads in filters, sort, identifiers |
| T-SEC-02 | Stored/reflected XSS payloads in names, notes, complaints, chatbot input |
| T-SEC-03 | CSRF on web POST; SameSite/Secure/HttpOnly cookie flags |
| T-SEC-04 | Upload: wrong MIME, double extension, polyglot, oversize, path traversal name, unauthorised download, signed URL expiry; CSV injection in exports |
| T-SEC-05 | Login throttling; sync/API/track/OTP/chat rate limits |
| T-SEC-06 | Security headers present (CSP, HSTS, nosniff, frame options, referrer policy) |
| T-AUDIT-01 | Audit hash chain verification and tamper detection |
| T-AUDIT-02 | Parcel event hash chain tamper detection |
| T-CRYPTO-01 | PII encrypted at rest; hashes used for lookup; no PII in logs |
| T-CRYPTO-02 | Offline queue encrypted; cleared appropriately on logout; device revoke blocks sync |
| T-VERIFY-01 | Tracking verification: enumeration resistance, generic errors, attempt lockout, token binding/expiry |
| T-CHAT-01 | Chatbot cannot be prompted to reveal personal data pre-verification; no data invented |
| T-ALERT-04 | Override accountability and audit |
| - | Secrets scan (`git grep` patterns, no `.env` committed); dependency audit output reviewed |

## 7. Defect management
- Severity: `S1 Critical` (data loss, tenant leak, auth bypass, audit failure, system unusable), `S2 High` (mandatory scenario fails, security control missing, wrong regulatory calculation), `S3 Medium` (workaround exists, UX defect affecting a workflow), `S4 Low` (cosmetic).
- Every defect: ID, title, severity, requirement/test ID, steps, expected/actual, evidence, owner, status, fix commit, retest result.
- Release gate: zero open S1/S2 defects; S3 documented with workaround; security high/critical findings closed or explicitly accepted by Security Lead with rationale.

## 8. Entry and exit criteria
**Entry (per build):** code merged after review; lint clean; migrations run on fresh DB; unit tests green; seeded mock data loads; environment reachable.
**Exit (release):** all mandatory scenarios pass on the release candidate; RBAC, tenant, sync, audit, MFA, upload, rate-limit tests pass; audit verify passes; backup restore drill passed or gap documented; SSP checklist signed; RTM updated with evidence paths; QA acceptance report and release recommendation issued; PM final checklist complete.

## 9. Evidence and reporting
- Automated test output saved as CI logs or `docs/evidence/tests/` excerpts.
- Each acceptance scenario: screenshot/log path stored under `docs/evidence/<scenario-id>/` and linked from the RTM.
- QA report covers: tests executed/passed/failed, defects by severity, security findings, scenarios passed, unverified items with reasons, release recommendation.
- Test execution is reported honestly: skipped tests (e.g. PostgreSQL-only, Docker-dependent) are listed with the reason; they are never counted as passed.

## 10. Test schedule
| When | Focus | Gate |
|---|---|---|
| Sprint 1 (30 Dec-1 Jan) | Auth, MFA, RBAC route matrix, tenant isolation foundation, audit chain | Foundation tests green |
| Sprint 2 (1-3 Jan) | Parcel lifecycle, projection, tariff, licensing, standards, risk unit tests | Engine tests green |
| Sprint 3 (3-5 Jan) | Sync/offline (API + client), idempotency, CSV import, API scopes, notifications | Scenarios 1-7, 13-14 pass |
| Sprint 4 (5-7 Jan) | Verification/chatbot, complaints/evidence, alerts/escalation/override, dashboard KPI accuracy, exports | Scenarios 8-12, 15-20 pass |
| Sprint 5 (7-8 Jan) | Full regression, security pass, performance sanity, backup restore, UAT | QA acceptance report |
| 9 Jan | Re-run on release candidate; evidence pack complete | Release recommendation to PM |

## 11. Known testing limitations at planning time
- Flutter mobile builds cannot be tested until the toolchain is installed (decision D2 affects whether they are in scope).
- PostgreSQL/PostGIS parity tests and Docker/HTTPS checks depend on installing Docker or a PostgreSQL service; any untested item is disclosed in the QA report.
- Real SMS/WhatsApp delivery is not testable without provider credentials; tests assert driver behaviour and simulated status only.
- OWASP ZAP scan is planned as a manual/optional step, not guaranteed unless the tool is available.
