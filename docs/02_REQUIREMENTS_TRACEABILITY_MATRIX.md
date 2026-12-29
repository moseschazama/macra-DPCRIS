# Requirements Traceability Matrix (RTM)

- **Status as at:** 29 December 2026 (planning baseline, pre-implementation)
- **Sources:** `AD` = 2026 Build Digital Innovation Challenge advert (verified, 9 pages, see `docs/source/`); `TOR-PENDING` = detailed ToR (link inaccessible, not yet supplied); `PROP` = proposed engineering improvement, not a MACRA requirement; `ASSUME` = assumption requiring confirmation.
- **Status legend:** `Not started` | `In progress` | `Implemented` | `Verified` | `Blocked (ToR)`.
- **Rule:** a requirement is `Verified` only when its acceptance evidence exists and the named test has passed. No requirement is marked verified in this planning baseline.

## 1. Module map (provisional - pending ToR enumeration)

The advert requires **eight functional core modules across five layers** but does not list them. The map below is the proposed engineering decomposition; **TOR-PENDING-01** must confirm or replace it.

| Module | Name | Layer(s) | Lead roles | Scope summary |
|---|---|---|---|---|
| M1 | Field Capture & Offline Sync | 1 | 05, 04 | Agent auth, parcel registration fields, QR/barcode, lifecycle capture, local queue, background sync, retries, duplicate prevention |
| M2 | Parcel & Event Engine | 2 | 04, 02 | Operators, branches, routes, parcels, append-only events, tracking number, status projection, commitments, QR verification |
| M3 | Identity, Tenancy & Access | 2, cross | 04, 06 | Users, roles, permissions, operator scoping, MFA, sessions, audit of logins and changes |
| M4 | Licensing, Tariff & Revenue Assurance | 2, 3 | 04, 08, 10 | Licence snapshots, mock licensing sync, effective-dated tariffs, applied vs approved tariff checks, revenue balance records |
| M5 | Service Standards & Risk Intelligence | 2, 5 | 09, 04, 08 | Code-free standards by route/service type, on-time/at-risk/delayed states, delay-risk scoring, anomaly rules, explainability, AI action log |
| M6 | Integration Bridge | 3 | 10 | Versioned REST API, API client credentials, CSV upload/validation/mapping, integration run logs, idempotency |
| M7 | Consumer Connect | 4 | 04, 05, 09 | Public tracking, SMS/WhatsApp/email notifications, consent management, identity-verified chatbot (EN/Chichewa), complaints + evidence, satisfaction feedback |
| M8 | Regulatory Command Centre | 5 | 03, 04, 09, 10 | Sector KPIs, operator trends and scorecards, violation tracking, complaint investigation, evidence exports, alert inbox, escalation (email + officer mobile), human override |

## 2. Mandatory requirements traced to the advert

Columns: ID | Requirement (abbreviated from source) | Layer | Module | Verification | Acceptance evidence | Status.

### 2.1 Platform data set

| ID | Requirement | Layer | Module | Test | Acceptance evidence | Status |
|---|---|---|---|---|---|---|
| AD-01 | Single, multi-tenant, fully connected national platform processing the Minimum Parcel Data Set: system-generated IDs, route details, weight bands, applied tariffs, sender/receiver contacts, licensing snapshots, revenue balances, notification tracking | All | M2, M4, M7, M8 | T-API-01, T-REP-01 | Parcel record and event export containing every data-set element; schema reference | Not started |
| AD-02 | Eight functional core modules across five layers | All | M1-M8 (provisional) | Architecture review | Module map approved; reconciled with ToR | Blocked (ToR) |

### 2.2 Layer 1 - The Capture

| ID | Requirement | Layer | Module | Test | Acceptance evidence | Status |
|---|---|---|---|---|---|---|
| AD-L1-01 | Secure Android application for operator agents to capture parcel fields, sender/receiver contacts and notification consent | 1 | M1 | T-LIFE-01, T-RBAC-01 | Agent login, registration screen, consent captured on parcel record; build notes | Not started |
| AD-L1-02 | Embedded QR code and barcode generation and instant scanning utility | 1 | M1, M2 | T-LIFE-02 | Generated label (QR + Code128 tracking number); scan resolves parcel; screenshots/logs | Not started |
| AD-L1-03 | Offline capability to record lifecycle events (registered, dispatched, in transit, arrived, collected) without internet | 1 | M1 | T-SYNC-01, T-SYNC-02 | Airplane-mode registration and status updates queued locally; storage inspection | Not started |
| AD-L1-04 | Automatic background synchronisation with retry controls on reconnection, without data loss or duplication | 1 | M1, M2 | T-SYNC-03, T-SYNC-04, T-SYNC-05 | Sync receipts: accepted count = queued events; duplicate resubmission rejected; no lost events | Not started |

### 2.3 Layer 2 - The Engine

| ID | Requirement | Layer | Module | Test | Acceptance evidence | Status |
|---|---|---|---|---|---|---|
| AD-L2-01 | Tenant isolation: each operator's data kept entirely separated and unsearchable by competitors, while MACRA has global oversight | 2 | M3 | T-TEN-01, T-TEN-02, T-TEN-03 | Unauthorised cross-operator reads return 404/403; MACRA cross-tenant view audited; test output | Not started |
| AD-L2-02 | Compliance processing: automated evaluation of licence/fee snapshots, revenue assurance checking, and effective-dated tariff enforcement | 2 | M4 | T-LIC-01, T-TAR-01, T-TAR-02 | Licence snapshot recorded at registration; wrong/outdated tariff flagged; revenue balance computed; tests | Not started |
| AD-L2-03 | Service Standards Engine: code-free configuration of delivery-time commitments by route and service type; items tracked as on-time, at-risk or delayed | 2 | M5 | T-STD-01, T-STD-02 | Admin UI configures commitment without code; parcel states transition on evaluation; tests | Not started |

### 2.4 Layer 3 - The Bridge

| ID | Requirement | Layer | Module | Test | Acceptance evidence | Status |
|---|---|---|---|---|---|---|
| AD-L3-01 | Secure integration framework connecting existing operator platforms via versioned APIs | 3 | M6 | T-API-01, T-API-02 | `/api/v1` OpenAPI contract; authenticated batch creation; integration test report | Not started |
| AD-L3-02 | Validated CSV file imports mapping varied source formats into the uniform DPCRIS schema | 3 | M6 | T-CSV-01, T-CSV-02 | Two differently formatted sample CSVs mapped; rejected rows reported with reasons; run log | Not started |
| AD-L3-03 | Mock MACRA licensing connector fetching valid, expired or suspended operator credentials without creating duplicate records | 3 | M4, M6 | T-LIC-01, T-LIC-02 | Connector responses for all three statuses; re-sync creates no duplicate licences; labelled MOCK | Not started |

### 2.5 Layer 4 - The Connect

| ID | Requirement | Layer | Module | Test | Acceptance evidence | Status |
|---|---|---|---|---|---|---|
| AD-L4-01 | Real-time automated notifications to sender and receiver via SMS, WhatsApp or email on arrival and collection | 4 | M7 | T-NOTIF-01, T-NOTIF-02 | Notification records created on arrival/collection; consent respected; simulated delivery log; driver interface | Not started |
| AD-L4-02 | Identity-verified AI chatbot for tracking queries; English required, Chichewa desirable | 4 | M7, M5 | T-CHAT-01, T-CHAT-02, T-CHAT-03 | Chat refuses details before verification; answers only from backend tracking data; EN and NY intents tested; AI action logged | Not started |
| AD-L4-03 | Consumer applications (Android and iOS) for tracking, managing consent preferences, lodging complaints with supporting evidence uploads and recording satisfaction scores | 4 | M7 | T-COMP-01, T-COMP-02, T-COMP-03 | Consumer flows for tracking, consent toggle, complaint + file upload, satisfaction score; platform delivery per decision D2 | Not started |

### 2.6 Layer 5 - The Response

| ID | Requirement | Layer | Module | Test | Acceptance evidence | Status |
|---|---|---|---|---|---|---|
| AD-L5-01 | Command-centre web dashboard with real-time streaming UI: sector-wide KPIs, operator trends, violation tracking and consumer complaint evidence exports | 5 | M8 | T-REP-01, T-EXP-01 | Dashboard screens on real DB queries; live parcel event updates; CSV/JSON evidence export for a complaint | Not started |
| AD-L5-02 | Explainable AI guardrails: auto-trace for minor delays using configurable thresholds; escalate serious violations to human officers via email and an independent custom mobile app; all actions logged, transparent, human-overridable | 5 | M5, M8 | T-ALERT-01, T-ALERT-02, T-ALERT-03, T-ALERT-04 | Alert with reasons and evidence; auto-trace created; escalation email logged; officer mobile inbox shows alert; officer overrides and decision is audited | Not started |

### 2.7 Security and privacy by design

| ID | Requirement | Layer | Module | Test | Acceptance evidence | Status |
|---|---|---|---|---|---|---|
| AD-SEC-01 | Mandatory System Security Plan with data-flow maps, threat models and verified cryptographic implementation details | Cross | All | Security review | `06_SECURITY_PLAN.md`/SSP final with DFD, STRIDE model, crypto configuration evidence | Not started |
| AD-SEC-02 | Comply with Data Protection Act, 2024: data minimisation; explicit consent logging for notifications; identity checks before showing personal parcel records; automated retention and anonymisation workflows | Cross | M3, M7 | T-CONSENT-01, T-CHAT-01, T-RET-01 | Consent table entries with timestamps; masked tracking; retention command anonymises aged records; tests | Not started |
| AD-SEC-03 | Role-based access control enforced on every endpoint | Cross | M3 | T-RBAC-01, T-RBAC-02, T-RBAC-03 | Route-by-route RBAC matrix test; unauthorised role receives 403 on every protected route | Not started |
| AD-SEC-04 | Strict multi-factor authentication for MACRA officers | Cross | M3 | T-MFA-01 | MACRA login requires TOTP second factor; bypass attempts rejected; test output | Not started |
| AD-SEC-05 | Cryptographic encryption in transit and at rest, including on-device field storage | Cross | M1, M3 | T-CRYPTO-01, T-CRYPTO-02 | TLS config (HSTS); encrypted casts/ciphertext in DB; encrypted local queue design and verification | Not started |
| AD-SEC-06 | Rate limiting | Cross | M3, M6, M7 | T-SEC-05 | 429 responses after configured threshold on auth, track and API endpoints | Not started |
| AD-SEC-07 | Immutable, tamper-proof audit log tracking logins, data changes and AI actions | Cross | M3, M5, M8 | T-AUDIT-01, T-AUDIT-02 | Hash-chained audit entries for login, parcel update and AI action; verification command detects tampering | Not started |

### 2.8 Deliverables and submission

| ID | Requirement | Verification | Acceptance evidence | Status |
|---|---|---|---|---|
| AD-DEL-01 | Working end-to-end system demonstrated across all five layers using mock operator datasets and simulated external services | T-E2E-01 | Recorded demo + seeded mock operator data clearly labelled | Not started |
| AD-DEL-02 | Clean, modular, documented source code deployed to designated MACRA repository with deployment and running instructions | Code review, README run-through | Repository, README, deployment guide | Not started |
| AD-DEL-03 | System Architecture Document, Uniform Data Schema definitions, interactive OpenAPI-compliant API documentation | Docs review | `03_SYSTEM_ARCHITECTURE.md`, `04_DATABASE_DESIGN.md`, OpenAPI 3.1 file + interactive docs route | Not started |
| AD-DEL-04 | Final System Security Plan | Security review | SSP document with DFD, threat model, crypto details | Not started |
| AD-DEL-05 | Operator materials: plain-language field-agent quick-start guides, in-app help prompts, technical operator integration onboarding kits | Materials review | `docs/guides/` set; in-app help content; onboarding kit | Not started |
| AD-DEL-06 | Handover framework: RTM mapping functionalities to acceptance evidence; handover pack with configuration scripts, backup/restore routines and running-cost projections | Handover review | This RTM with evidence column completed; `docs/handover/` pack | Not started |
| AD-SUB-01 | Proposal emailed to ict4development@macra.mw by 10 Jan 2027 10:00 with exact subject and mandatory inclusions (technical specs + architecture; security/privacy by design; API integration approach; tracking + AI notification engine methodology; member consents) | Submission check | Sent-email record; proposal PDF/DOCX; consent forms | Not started |
| AD-SUB-02 | Team of at most 5 eligible members; at least one coder; no conflicts of interest | Eligibility check | Team register and declarations | Not started |
| AD-SUB-03 | IP assignment terms acknowledged; running-cost schedule prepared | Legal review | Signed assignment; cost schedule | Not started |

## 3. ToR-dependent items (blocked until ToR supplied)

| ID | Item | Handling until resolved |
|---|---|---|
| TOR-PENDING-01 | Enumeration of the eight core modules | Provisional M1-M8 map in section 1 |
| TOR-PENDING-02 | Detailed API specifications | Generic versioned REST design in `05_API_SPECIFICATION.md` |
| TOR-PENDING-03 | Mock operator datasets and integration scenarios | Team constructs labelled mock datasets; importer is format-agnostic |
| TOR-PENDING-04 | Prescribed technology/deployment constraints | Laravel/PHP/PostgreSQL direction used; deployment kept container-ready |
| TOR-PENDING-05 | Acceptance criteria and proposal format | Evidence column left provisional |
| TOR-PENDING-06 | Whether prototype is due with proposal | Prototype target 9 Jan regardless |
| TOR-PENDING-07 | Officer mobile app platform requirements | PWA officer inbox possible; native app only if toolchain |
| TOR-PENDING-08 | Prescribed schema field names/codes | Mapping layer isolates external names from internal schema |
| TOR-PENDING-09 | Statutory fees, licence categories, tariffs, service standards | All values seeded as clearly labelled CONFIGURABLE defaults |

## 4. Proposed engineering improvements (not MACRA requirements)

| ID | Proposal | Module | Value | Priority |
|---|---|---|---|---|
| PROP-01 | Hash-chained audit log with `audit:verify` command | M3 | Tamper evidence | P0 |
| PROP-02 | Client event UUID + `Idempotency-Key` on all writes | M1, M6 | No duplicates, safe retries | P0 |
| PROP-03 | Rules-first explainable risk engine with versioned rule set and configurable thresholds | M5 | Auditable, testable, deterministic | P0 |
| PROP-04 | Privacy-preserving public tracking (masked PII, rate-limited) | M7 | Data minimisation | P0 |
| PROP-05 | Notification outbox with retries and delivery status | M7 | Reliability | P1 |
| PROP-06 | Malawian district coverage and bottleneck map (PostGIS) | M8 | Geographical regulatory insight | P1 |
| PROP-07 | Operator performance scorecard derived only from recorded data | M8 | Transparent oversight | P0 |
| PROP-08 | Bilingual chatbot intents (English + Chichewa) with identity verification | M7 | Inclusion | P1 |
| PROP-09 | Offline local queue encrypted on device | M1 | Device-loss protection | P1 |

## 5. Innovation requirements (optional, from brief section 9)

| ID | Innovation | Tier | Module | Status |
|---|---|---|---|---|
| INN-A | Intelligent parcel delay-risk engine using actual events and configurable thresholds | Core differentiator | M5 | Not started |
| INN-B | Malawi courier intelligence map (district coverage, route performance, bottlenecks) | Optional | M8 | Not started |
| INN-C | Digital parcel evidence trail (custody, events, evidence, hash chain, complaint linkage) | Core differentiator | M2, M8 | Not started |
| INN-D | Bilingual customer assistant (English/Chichewa) with identity verification | Required English; Chichewa desirable | M7 | Not started |
| INN-E | Operator performance scorecard | Core | M8 | Not started |
| INN-F | Explainable regulatory alerting with human escalation and override | Core | M5, M8 | Not started |

## 6. Traceability summary (planning baseline)

| Layer | Mandatory advert requirements | Verified |
|---|---:|---:|
| Platform data set | 2 | 0 |
| Layer 1 - Capture | 4 | 0 |
| Layer 2 - Engine | 3 | 0 |
| Layer 3 - Bridge | 3 | 0 |
| Layer 4 - Connect | 3 | 0 |
| Layer 5 - Response | 2 | 0 |
| Security and privacy | 7 | 0 |
| Deliverables/submission | 6 | 0 |
| **Total** | **30** | **0** |

Totals exclude ToR-dependent items and proposals. The matrix is updated at the end of every sprint with test references and evidence paths.
