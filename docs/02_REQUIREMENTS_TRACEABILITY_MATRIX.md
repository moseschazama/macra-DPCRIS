# Requirements Traceability Matrix (ToR baseline)

- **Status date:** 29 December 2026
- **Sources:** `TRACK 1 WORKFLOW.pdf` (Terms of Reference, layer schedules P1-01 to X-10), `DPCRIS COMPREHENSIVE TERMS OF REFERENCE.pdf`, `DPCRIS DUMMY DATA.xlsx` (22 sheets), the build in this repository, and the automated tests.
- **Status legend:** `Implemented` = code path exists and is reachable in the running system; `Partial` = some behaviour exists but a stated check would fail; `Missing` = no code path; `Draft` = document exists but is not final.
- **Evidence rule:** a requirement is `Implemented` only when a route, service and test or demo path exist. Nothing here is marked as judged or accepted by MACRA.
- **Test evidence:** `php artisan test` runs 16 tests (46 assertions). Named tests are in `tests/Feature/CorePlatformTest.php` and `tests/Feature/ApiAccountTest.php`.

## 1. Experiences and entry points that exist today

| Experience | Entry points | State |
|---|---|---|
| Public and customer web | `/`, `/track`, `/chat`, `/complaints`, `/complaints/{ref}`, `/send`, `/service-points`, `/register`, `/account/*` | Implemented |
| Merchant portal | `/merchants/register`, `/merchant`, `/merchant/shipments/create`, `/merchant/payments` | Implemented (basic) |
| Field capture – installable PWA | `/agent` with service worker `public/sw.js`, encrypted local vault, outbox and sync | Implemented |
| Field capture – mobile app | `flutter/dpcris` (Android and iOS targets), customer and agent roles, offline outbox | Implemented, agent search and QR gaps |
| Operator portal | `/operator/*`: dashboard, parcels, events, alerts, traces, complaints, imports, tariffs, standards, licence, devices, API clients, users, reports, network | Implemented; no booking queue, dispatch/manifests or route management |
| MACRA command centre | `/macra/*`: dashboard, operators, licences, parcels, alerts, traces, tariffs, standards, complaints, audit, users, settings, reports, intelligence | Implemented; no exports, corrective actions or officer mobile |
| API | `/api/v1/*`: auth, agent, customer, public, connector | Implemented; OpenAPI file still pending |

Tenancy, roles (`consumer`, `agent`, `operator_admin`, `branch_manager`, `macra_officer`, `macra_admin`, `merchant`), MFA for staff roles, and per-endpoint permission middleware are active. `CorePlatformTest::test_operator_cannot_access_macra_command_centre` and `test_macra_command_centre_allows_confirmed_mfa_officer` cover this boundary.

## 2. Layer 1 – The Capture (P1)

| ID | Requirement | Status | Evidence / gap |
|---|---|---|---|
| P1-01 | Secure agent login tied to one operator; app locks after inactivity | Partial | `POST /api/v1/auth/login` issues an `agent` token; device UUID is registered. The PWA has a passphrase vault; there is no idle auto-lock timeout in the PWA or the Flutter app. |
| P1-02 | Parcel registration with the minimum parcel data set | Partial | `ParcelRegistrationService`, `SyncService` validation, PWA form and Flutter `register_parcel_sheet.dart`. Missing: WhatsApp numbers, dimensions, collection point, dimensions band. |
| P1-03 | Sender and receiver phone, email, WhatsApp and separate consent | Partial | Phone and email captured; consents for `sms`, `email`, `whatsapp` are recorded by `NotificationDispatcher::recordConsent`. WhatsApp numbers have no column, so they cannot be stored. |
| P1-04 | Origin and destination district from a fixed list | Implemented | `districts` in `AgentController::bootstrap`; both apps require both values. |
| P1-05 | Tariff display and charge record | Partial | The agent enters the charge, and the server flags a mismatch with the approved tariff (`TariffResolver`, `ComplianceMonitor`). Tariffs are not returned in agent bootstrap and are not shown in the apps, so the agent cannot see the approved price offline. |
| P1-06 | Parcel ID plus QR/barcode, printable as label or receipt | Implemented | `ParcelLabelService` builds a public tracking link and a QR matrix with the built-in `QrCode` encoder (byte mode, level M). `/operator/parcels/{parcel}/label` prints a 100 mm × 150 mm label; `GET /api/v1/agent/parcels/{trackingNo}/label` returns the same code to the app. Tested. |
| P1-07 | Scan to open a parcel | Implemented | PWA camera scan; Flutter `scan_screen.dart` (mobile_scanner); unknown codes open the event form. |
| P1-08 | Status events with time, agent, district; collector name on collection | Partial | `ParcelEventService` records time, actor, agent, branch, district. `collector_name` is not captured or stored. |
| P1-09 | Offline-first for capture, scan and events | Implemented | PWA encrypted outbox (`public/sw.js`, agent page); Flutter outbox in `AppSession` (`shared_preferences`). |
| P1-10 | Automatic sync on reconnect with retry | Partial | Server is idempotent (`test_agent_sync_is_idempotent_for_duplicate_client_uuid_and_batch`). The Flutter app syncs automatically when connectivity returns; the PWA still needs a button press. |
| P1-11 | Visible sync status | Implemented | Flutter connection card, outbox list, last sync time; PWA queued/last-sync counters. |
| P1-12 | Input checks with clear messages | Implemented | Server validation in `SyncService` and `ParcelRegistrationService`; client-side checks in both apps; rejected items keep the server reason in the outbox. |
| P1-13 | Device data protection; lost device can be disabled | Partial | PWA vault uses AES-GCM with a passphrase. Flutter stores the outbox as plain JSON in `shared_preferences`. Device revocation exists in the operator portal (`/operator/devices`). |
| P1-14 | Agent can view and search own recent parcels | Partial | `GET /agent/parcels` returns the last 40 with events; operator web list has search by tracking number. Flutter agent list has no search by receiver name. |
| P1-15 | In-app help for registration, collection and failed sync | Partial | PWA shows inline hints; Flutter has no help screens. |
| P1-16 | Failed delivery, return, cancellation with reasons; proof of delivery; order and correction history | Partial | Event types include `exception`, `returned`, `cancelled` with notes; history is append-only. No evidence capture (photo, signature, OTP) for proof of delivery or collection. |

## 3. Layer 2 – The Engine (P2)

| ID | Requirement | Status | Evidence / gap |
|---|---|---|---|
| P2-01 | Ingestion API; repeated submissions ignored | Implemented | `POST /api/v1/agent/sync` and `/api/v1/connector/parcels`; duplicate `client_parcel_uuid` and `client_event_id` return `duplicate`. Tested. |
| P2-02 | Central store for parcels, events, operators, agents, users, consent, alerts, standards, tariffs, corrective actions, audit | Partial | 11 migrations and 43 models, including `fee_assessments`, `revenue_declarations` and `reconciliation_exceptions`. No corrective-action table. |
| P2-03 | Multi-tenant separation; MACRA sees all | Implemented | Operator scoping in every controller; cross-tenant denial test; MACRA cross-tenant pages. |
| P2-04 | Roles and per-endpoint access control | Implemented | `role` and `permission` middleware; role/permission seeders; tests for operator vs MACRA. |
| P2-05 | Approved tariff table; flag different charges | Implemented | `TariffResolver`, `tariff_mismatch`, MACRA and operator tariff screens. |
| P2-06 | Configurable service standards per service and route | Implemented | `ServiceStandardResolver`, `/macra/standards` create screen, promise stored per parcel. |
| P2-07 | On time / at risk / delayed tracking with delay duration | Implemented | `ServiceStandardEvaluator`, `service_state`, delay hours in the MACRA parcel views. |
| P2-08 | Explainable parcel and operator risk score | Implemented | `RiskEngine`, `RiskAssessment`, contributing indicators and rule versions. |
| P2-09 | Event engine to Layer 4 and Layer 5, retry, no duplicates | Implemented | `ParcelEventService` → `NotificationDispatcher`, `ComplianceMonitor`; notifications track attempts and status. |
| P2-10 | Configuration without code | Implemented | `Setting` model and `/macra/settings`; thresholds read from configuration. |
| P2-11 | Tamper-evident audit log | Implemented | `AuditLog` hash chain, `IntegrityVerifier`, `/macra/audit` plus a verification action. |
| P2-12 | Security controls: encryption, secrets, rate limits, validation | Implemented | Encrypted PII columns (`PiiHasher`), CSRF, Sanctum, login and public-API rate limits, validation on every write. |
| P2-13 | Consent and retention | Implemented | `Consent`, `RetentionService::anonymise`, consent revocation. |
| P2-14 | Documented, versioned API with examples | Partial | Route list and rendered API page at `/api-docs`; no OpenAPI 3 file and no full endpoint examples. |
| P2-15 | Shared deployment with several operator feeds | Implemented | API clients per operator, imports per operator; two dataset formats in the workbook. |
| P2-16 | Load handling, 10,000 parcel records in one run | Missing | No load test or measured result. |
| P2-17 | Licence snapshots, renewal status, unverified on failed lookup | Implemented | `LicensingService`, mock connector, `OperatorLicence`, `ParcelLicenceSnapshot`, sync actions. |
| P2-18 | Fee management: assessments, due dates, balances, reconciliation | Implemented | `RevenueAssuranceService::assessFee` (2% of recorded charges, rate in Setting `fees.assessment_rate`), due date, paid and outstanding balance, `fee_assessment_events` ledger, `/macra/revenue` fee register. Tested. |
| P2-19 | Revenue assurance reconciliation by operator and period | Implemented | `RevenueAssuranceService::reconcile` compares recorded parcels and charges with the declaration and flags missing declaration, volume variance, revenue variance, omitted transaction, duplicate transaction, tariff exception and unpaid fee. Exceptions are deduplicated by fingerprint and reviewed by an officer. Tested. |
| P2-20 | Effective-dated tariff versions with exceptions | Implemented | `Tariff` effective dates and version column; mismatch checks use the effective version. |
| P2-21 | Configurable compliance risk across licensing, service, reporting, revenue, complaints | Partial | Risk uses delay, tariff, scan and complaint indicators; reporting and revenue inputs are absent. |
| P2-22 | Shared case services: traces and complaints, deadlines, escalation, metrics | Implemented | `TraceService`, `ComplaintService`, `ComplaintEvent`, `/operator/traces`, `/macra/complaints`. |

## 4. Layer 3 – The Bridge (P3)

| ID | Requirement | Status | Evidence / gap |
|---|---|---|---|
| P3-01 | Connector framework with API and CSV routes | Implemented | `/api/v1/connector/parcels`, `/connector/parcels/csv`, `/operator/imports`. |
| P3-02 | At least two operator formats mapped to one record | Partial | `CsvImporter` maps headers through the `dpcris.import.profiles` config; only one `default` profile ships, so a second named profile must be added and tested. |
| P3-03 | Validation with rejection list and reasons | Implemented | `ImportRun` errors per row, rejected-row list in `/operator/imports/{run}`. |
| P3-04 | Per-operator API keys, revocation, rate limits | Implemented | Keys and secrets hashed, revocation in `/operator/api-clients`, per-client scope and per-minute rate limit in `AuthenticateApiClient`. |
| P3-06 | Two existing operator integrations | Partial | Connector API and CSV import both work; the second named dataset format is not configured. |
| P3-07 | Operator data separation for integration credentials | Implemented | API client middleware binds a client to its operator. |
| P3-09 | Onboarding workflow with credentials, test, approval | Partial | API client creation and revocation screens exist; no checklist and no approval state. |
| P3-10 | Integration monitor with last success and failures | Partial | Import runs show status; licence sync shows last successful sync. There is no single monitor page for all feeds. |
| P3-11 | One integration standard | Implemented | `ParcelRegistrationService` is the only write path for all sources. |
| P3-12 | Integration kit: API docs, samples, operator setup guide | Partial | `/api-docs` page and dataset workbook; no operator setup guide yet. |
| P3-13 | MACRA licensing interface, replay-safe, stale-data status | Implemented | `Integrations` licensing mock (`config/dpcris.php` `mock_licensing`), sync action, last-sync timestamp, unverified status. |
| P3-14 | Financial integration: revenue declarations and payment references | Partial | Operators and officers record `revenue_declarations`; payments carry a reference and a repeated reference is recorded once. No file import path yet. |

## 5. Layer 4 – The Connect (P4)

| ID | Requirement | Status | Evidence / gap |
|---|---|---|---|
| P4-01 | Arrival alert to sender and receiver | Implemented | `NotificationDispatcher::notifyParcelEvent` on `arrived`; notification rows and simulated gateways. |
| P4-02 | Collection alert to both parties | Implemented | Same path on `collected`. |
| P4-03 | Channel chosen per person | Implemented | `sms`, `email`, `whatsapp` routes through `SmsGateway`, `WhatsAppGateway`, email mailer. |
| P4-04 | Delivery log, retry, no duplicates | Implemented | `Notification` attempts/status; `NotificationGateway` retries queued or failed rows. |
| P4-05 | Consent respected; instant opt-out | Implemented | `hasConsent` checked before every send; `revokeConsent`. |
| P4-06 | Identity check before parcel details | Implemented | `VerificationService` one-time code; `test_verified_recipient_can_confirm_delivery`. |
| P4-07 | Chatbot answers status, stage, expected delivery, history | Implemented | `ChatbotService::respond` from stored parcel data. |
| P4-08 | Chatbot safety: own parcels only, refuses others, says when it does not know | Implemented | Verification gate in `PublicPortalController::chatRespond`; limited intents; human hand-off text. |
| P4-09 | Android and iOS apps with parcels, timeline, alerts, chatbot, consent | Partial | Flutter app has sign-in, parcels, timeline, verification and complaints. No in-app notification inbox, no chatbot screen, no consent screen. iOS target scaffolded but not built. |
| P4-10 | Usable on weak connections with last known status | Partial | Agent outbox works offline. Customer screens require the network; no cached last status. |
| P4-11 | Consent management in the app | Partial | Consent can be revoked on the web; the app has no consent screen. |
| P4-12 | Minimum data and partly hidden contact details | Implemented | Masked public tracking; the receiver view hides the sender's contact. |
| P4-13 | Complaints with evidence, reference, progress, resolution, reopening | Implemented | `ComplaintService`, public and app forms, evidence download for operator and MACRA, status transitions. |
| P4-14 | Delivery and complaint-resolution satisfaction with duplicate control | Partial | Complaint satisfaction is stored and surveyed; delivery satisfaction is not captured separately. |

## 6. Layer 5 – The Response (P5)

| ID | Requirement | Status | Evidence / gap |
|---|---|---|---|
| P5-01 | Detect delays, tariff mismatch, missing scans, uncollected parcels, repeat failures | Implemented | `ComplianceMonitor::evaluate`, `service_state`, alert types. |
| P5-02 | Configurable minor/serious delay and escalation time | Implemented | `Setting` rows and `/macra/settings`; thresholds read at run time. |
| P5-03 | Automatic trace for minor delays, logged | Implemented | `TraceService::openAutoTrace`, `AiAction` log. |
| P5-04 | Serious delay raises a human alert | Implemented | `AlertService` creates alerts that need officer action. |
| P5-05 | Officer alerts by email and in a custom mobile app | Partial | Email via the notification gateway. The mobile app has no MACRA role or alert inbox. |
| P5-06 | Acknowledge, assign, escalate; shared state across channels | Partial | Acknowledge and escalation exist (`/macra/alerts/{alert}/acknowledge`, overdue escalation). No assignment to a colleague and no second channel. |
| P5-07 | Command-centre display with live alerts | Partial | Server-rendered dashboard and alert queue; no polling or push, so a refresh is needed. |
| P5-08 | Officer mobile access with MFA | Missing | No MACRA role in the mobile app. |
| P5-09 | KPI dashboard by operator, service and district | Implemented | `ReportingService::macraOverview`, dashboard and intelligence pages. |
| P5-10 | Performance against standards, national view | Implemented | Standards and evaluations on the MACRA dashboard. |
| P5-11 | Comparison over time and district | Implemented | `/macra/intelligence` district table with origin, destination, active, delayed and at-risk counts. |
| P5-12 | Corrective action tracking with before/after result | Missing | No corrective action model, screen or comparison. |
| P5-13 | Full parcel evidence and export for enforcement | Partial | MACRA parcel page shows events, evaluations, alerts and notifications; no export file. |
| P5-14 | Report export as PDF or CSV | Implemented | `ReportExporter` with a built-in `PdfDocument` writer. `/macra/reports/export/{csv|pdf}` and `/operator/reports/export/{csv|pdf}`, with a period selector and download buttons on both pages. CSV quotes risky cells. Tested. |
| P5-15 | AI audit and officer override | Partial | `AiAction` records rule, input and outcome; no officer override or stop action. |
| P5-16 | Integrated analytics for all eight functional areas | Partial | Tracking, licences, risk, complaints and standards are covered; fees, revenue and satisfaction are not. |
| P5-17 | Shared notification delivery and escalation | Implemented | `NotificationDispatcher` with channels, retries, duplicate suppression and consent. |
| P5-18 | Regulatory case review for revenue, licensing and compliance exceptions | Partial | Licensing and complaint cases exist; revenue exception cases do not. |

## 7. Cross-layer rules (X)

| ID | Requirement | Status | Evidence / gap |
|---|---|---|---|
| X-01 | System Security Plan, draft then final | Draft | `docs/06_SECURITY_PLAN.md`. Must be re-checked against the ToR topic list before submission. |
| X-02 | Secure sign-in everywhere, no default passwords, no keys in code | Implemented | Password rules, TOTP MFA for staff, secrets in `.env`, hashed API secrets. |
| X-03 | Encryption in transit and at rest | Implemented | HTTPS in deployment, encrypted PII columns, hashed lookup columns, PWA AES-GCM vault. |
| X-04 | Audit trail | Implemented | Hash-chained `AuditLog` with verification screen. |
| X-05 | One common parcel record across layers | Implemented | Single `Parcel` model and one registration service for app, API and CSV. |
| X-06 | Source code with install and run instructions | Implemented | `README.md`, `scripts/setup-local.ps1`, `scripts/start-local.ps1`. |
| X-07 | Architecture, schema, API docs, integration kit, operator guides | Partial | `docs/03`, `docs/04`, this matrix, `/api-docs`. Missing: OpenAPI file, integration kit pack, operator guides. |
| X-08 | Operator quick-start, step-by-step guide, in-app help | Partial | `/help` page and inline PWA hints; no operator guide pack. |
| X-09 | Demo data: two operator formats, licensing snapshots, revenue, events, complaints, satisfaction | Partial | `DemoDataSeeder` seeds parcels, events, complaints, satisfaction and the mock licence registry. Revenue declarations are absent; only one CSV profile is configured. |
| X-10 | Recovery and handover: configuration, dependencies, backup/restore, load profile | Partial | Setup scripts and Docker files exist; no tested backup/restore procedure or measured load profile. |

## 8. Grand Final scenario readiness

| Step | Scenario action | Ready? |
|---|---|---|
| 1 | Agent registers a parcel offline with an identifier and label | Partial – QR/label generation missing |
| 2 | Reconnect, sync once, record appears for MACRA | Ready (`agent/sync`, dashboard) |
| 3 | Two operator formats map to one schema | Partial – one profile configured |
| 4 | Arrival alert to sender and receiver | Ready |
| 5 | Verified receiver asks the chatbot; refuses another person's parcel | Ready on web; app chatbot missing |
| 6 | Minor delay starts an automatic trace | Ready |
| 7 | Serious delay alerts an officer; acknowledge and assign | Partial – assignment and mobile alert missing |
| 8 | Corrective action with before/after performance | Missing |
| 9 | Export parcel evidence | Partial – QR label prints; evidence pack export missing |
| 10 | Tenant isolation and audit walkthrough | Ready |
| 11 | Sync licence, renewal and fee records; show failure warning | Partial – fee reminder events missing |
| 12 | Reconcile revenue, declared revenue and fees | Ready (`/macra/revenue`, exception review) |
| 13 | Complaint, operator response, escalation, resolution, feedback | Ready |
| 14 | Renewal, fee and complaint notices plus an integrated report export | Partial – fee notices missing; CSV and PDF report export ready |

## 9. Priority gap list

Closed since the last review: revenue, fees and reconciliation (P2-18, P2-19), report exports (P5-14) and the parcel QR label (P1-06).

1. **Corrective actions and fee notices** (P2-18, P3-14): corrective action record with a before/after performance view, and fee reminder events.
2. **Officer mobile alerts** (P5-05, P5-08): add a MACRA role to the app with an alert inbox and acknowledge action.
3. **App completeness** (P4-09 to P4-11): consent screen, chatbot, notification inbox, cached last status, encrypted local storage.
4. **Integration profile B and monitoring** (P3-02, P3-06, P3-10): add the second dataset format and one monitor page.
5. **OpenAPI file, operator guides, SSP review** (P2-14, P3-12, X-01, X-07, X-08).
6. **Load profile and backup/restore** (P2-16, X-10).
