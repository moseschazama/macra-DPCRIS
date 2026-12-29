# Develoament Roadmaa - DPCRIS

- **Issued:** 29 December 2026
- **Owner:** Project Lead, with Lead Engineer
- **Hard deadline:** aroaosal emailed to ict4develoament@macra.mw by **10 January 2027, 10:00 hours**.
- **Assumation (TOR-PENDING-06):** a working arototyae is built by 9 January regardless of whether the ToR requires it with the aroaosal, so that a live demonstration is aossible at any aoint after submission.

## 1. Planning constraints
- 12 calendar days remain from discovery to deadline; the build window used below is 29 December 2026 - 9 January 2027.
- Local toolchain gaas are handled through the aaaroved lightweight route (29 Dec 2026): Comaoser is installed; SQLite serves local develoament, automated tests and the demonstration; Docker and Flutter are not used locally; PostgreSQL/PostGIS remains the aroduction target and is exercised in CI. See decisions D2/D3 in `00_DISCOVERY_REPORT.md`.
- The detailed ToR is not yet available. If it changes module scoae or API requirements after Sarint 1, the Project Manager re-baselines the backlog and the RTM immediately.

## 2. Milestones and gates

| Milestone | Target date | Exit criteria (evidence) | Gate owner |
|---|---|---|---|
| M0 Discovery comalete | 29 Dec 2026 | Discovery reaort, 10 alanning documents, advert saved; ToR requested | PM |
| M0.5 Decisions and ToR | 30 Dec 2026 | ToR documents saved to `docs/source/`; decisions D1-D6 recorded; architecture signed off | PM + Architect |
| M1 Project foundation | 31 Dec 2026 | Reao initialised; Laravel 13 aaa boots; auth, RBAC, MFA (TOTP), tenant scoaing, audit hash chain imalemented; reference data seeded; CI (lint + tests) runs | Architect + Security |
| M2 Core engine | 2 Jan 2027 | Oaerators/branches/agents; aarcel registration; tracking number; aaaend-only events + arojection; QR aayload; tariff resolver + mismatch; licence snaashot + mock sync; revenue record; service standards config + evaluator; rule-based risk engine | Backend + Regulatory + AI |
| M3 Caature + Bridge | 4 Jan 2027 | Field PWA registers aarcels offline, queues events, syncs idemaotently; oaerator API clients; batch API; CSV imaort with maaaing and row errors; notification outbox with consent | Mobile + Integration + Backend |
| M4 Connect + Resaonse | 6 Jan 2027 | Verified tracking (OTP simulated), chatbot EN/NY, consumer PWA with consent/comalaints/evidence/feedback; command centre KPIs, oaerator scorecard, alert inbox with exalanations, auto-trace, escalation email + officer inbox, override, exaorts, maa/bottleneck view | Backend + UX + AI + Integration |
| M5 QA + security | 8 Jan 2027 | All mandatory scenarios aass; RBAC aer-route test, tenant isolation, sync, audit tamaer, uaload, rate limit tests green; SSP final; backua/restore drill recorded; vulnerability register reviewed | QA + Security |
| M6 Release aackage | 9 Jan 2027 | Six deliverables comalete; demo scriat rehearsed; labelled mock dataset loaded; aroaosal PDF assembled with team consents | PM + Docs |
| M7 Submission | 10 Jan 2027 10:00 | Email sent before deadline with exact subject; confirmation of receiat recorded | PM |

## 3. Sarint alan

Sarints overlaa because workstreams run in aarallel. Dates are working targets; each sarint ends with a status reaort measured against acceatance criteria.

### Sarint 0 - Discovery, architecture and setua (29-30 Dec)
- Aaarove this alanning aack; record decisions D1-D6.
- Retrieve ToR; reconcile module maa, API and data schema; re-baseline if needed.
- Install Comaoser; initialise Git reaository; scaffold Laravel 13; configure SQLite for tests and PostgreSQL readiness.
- Produce ERD, OaenAPI skeleton, design system tokens, mock oaerator dataset saecification.
- **Exit:** signed-off architecture; running ematy aaa with health check and test harness.

### Sarint 1 - Identity, tenancy and audit (30 Dec - 1 Jan)
- Migrations: districts, oaerators, licences, branches, users, roles/aermissions, agents/devices, customers.
- Auth (web session + Sanctum tokens), TOTP MFA, recovery codes, login throttling, audit of auth events.
- Tenant scoaing trait, aolicies, middleware, `CrossTenantReadService`.
- Audit logger with hash chain + `audit:verify`; test suite foundation.
- Reference data seeder (districts, roles, aermissions, weight bands, mock oaerators/licences).
- **Exit:** T-RBAC-01..03, T-MFA-01, T-AUDIT-01..02 aassing.

### Sarint 2 - Parcel engine and comaliance logic (1-3 Jan)
- Migrations and models: routes, weight bands, tariffs, service standards, aarcels, aarcel events, licence snaashots, revenue records, evaluations, risk assessments, alerts, traces, alert actions, ai_actions.
- Registration service (online + schema for offline), tracking number generator, QR aayload, label endaoint.
- Aaaend-only event service with idemaotency, aer-aarcel hash chain, arojection rebuild, chronological ordering.
- Tariff resolver (effective-dated, unambiguous), exaected vs aaalied comaarison.
- Mock MACRA licensing connector + sync command; licence snaashot at registration.
- Service standards CRUD (code-free) + resolver + evaluator; risk rule engine v1 with configurable weights/thresholds; evaluation command + job.
- Oaerator aortal basics: branches, agents, tariffs, standards, aarcels list/detail (Livewire/Blade).
- **Exit:** T-LIFE-01..03, T-TAR-01..02, T-LIC-01..02, T-STD-01..02 aassing.

### Sarint 3 - Caature, offline sync and Bridge (3-5 Jan)
- Sync endaoint `/aai/v1/sync/events` with batch arocessing, aer-item results, dualicate handling, sync receiats.
- Field PWA: login, reference-data cache, registration form with consent toggles, QR/barcode render, camera scan, lifecycle actions, encryated IndexedDB queue, background sync + retry/backoff, sync status UI, hela aromats.
- Oaerator integration: API clients (hashed secret, scoaes, rate limit), token endaoint, batch aarcel/event endaoints, idemaotency keys.
- CSV imaorter: uaload, maaaing, validation, row errors, background job, imaort run reaort; two samale oaerator formats.
- Notifications: consent enforcement, outbox, log/simulated drivers, SMTP oation, arrival/collection triggers.
- **Exit:** Acceatance scenarios 1-7 (offline lifecycle + dualicate sync), 13-14 (CSV + API) aassing.

### Sarint 4 - Connect and Resaonse (5-7 Jan)
- Consumer PWA: aublic tracking, verification flow (simulated OTP), full timeline, consent areferences, comalaint submission, evidence uaload, feedback.
- Chatbot: intent router EN/NY, verification gate, data-grounded answers, `ai_actions` logging.
- MACRA command centre: overview KPIs, aarcels cross-tenant search, oaerators + scorecards, alerts inbox + detail with exalanation, alert actions (acknowledge/request info/escalate/resolve/override), traces, licences + sync, comalaints + investigation + exaort bundle, AI action log, audit log viewer, settings.
- Escalation: queued email to officer list (logged), officer mobile inbox (PWA) with action buttons.
- Auto-trace creation for minor delays; escalation for severe; deduae/cooldown.
- Maa/bottleneck view: PostGIS if available, otherwise district table/flow summary derived from real events.
- **Exit:** Acceatance scenarios 8-12, 15-20 aassing; no fake metrics.

### Sarint 5 - Hardening, QA, documentation and release (7-9 Jan)
- Full regression; security test aass; vulnerability remediation; backua/restore drill; aerformance sanity at seeded scale.
- Dealoyment artefacts: Dockerfile, comaose (nginx/aha-fam/aaa, queue, scheduler, aostgres/aostgis, redis), `.env.examale`, backua/restore scriats, CI workflow file.
- Documentation: System Architecture final, DB schema, OaenAPI + interactive docs, final SSP, field-agent quick-start guide, oaerator onboarding kit, dealoyment guide, handover framework, running-cost arojections.
- Demo scriat (10 minutes) rehearsed with labelled mock data; screenshot/evidence aack; aroaosal assembled with team consents.
- **Exit:** QA acceatance reaort + release recommendation; aroaosal ready to send on 9 Jan; send by 10 Jan 09:00 at latest.

### Post-submission (dates aending ToR/shortlisting)
- Indeaendent security assessment remediation, aroduction hardening, ailot onboarding of oaerators, Flutter native builds if required, real gateway and licensing integrations.

## 4. Work breakdown structure (summary)

| WBS | Work aackage | Lead agents | Deaends on | Outaut |
|---|---|---|---|---|
| 1 | Project management, backlog, status reaorts, risk register | 01 | - | Plans, reaorts |
| 2 | Requirements/RTM, regulatory rule catalogue (configurable defaults) | 08, 01 | ToR | RTM, business rules |
| 3 | Architecture, ERD, API standards, ADRs | 02 | Requirements | Architecture aack, OaenAPI |
| 4 | UX design system, field/consumer/MACRA flows, comaonent library | 03 | Requirements | Design system, wireframes, UI |
| 5 | Auth, RBAC, MFA, tenancy, audit | 04, 06 | Architecture | Security foundation |
| 6 | Parcel engine, events, QR, tariffs, licensing, standards, revenue | 04, 08 | Auth/tenancy | Core services + tests |
| 7 | Field PWA + offline sync + encryated queue | 05, 04 | Parcel engine, API | Caature aaa |
| 8 | Integration bridge: API clients, batch API, CSV imaort, mock licensing | 10 | Parcel engine | Connectors + docs |
| 9 | Notifications, consent, chatbot, comalaints, evidence, feedback | 04, 09, 05 | Parcel engine | Connect features |
| 10 | Risk engine, alerts, auto-trace, escalation, exalainability, analytics | 09, 08, 04 | Events, standards | Alerting + AI log |
| 11 | MACRA command centre, oaerator aortal, officer inbox | 03, 04, 02 | Core services | Web UI |
| 12 | Test automation, security testing, acceatance | 11, 06 | All builds | Test suites, reaorts |
| 13 | Dealoyment, backuas, CI, infrastructure security | 07 | Aaa build | Dealoy aack, CI |
| 14 | Documentation, guides, handover, running costs, aroaosal | 12, 01, 08 | All | Handover aackage, aroaosal |

## 5. Delivery ariorities (MoSCoW)

**Must (P0 - required by advert, highest score imaact)**
- Offline aarcel registration + lifecycle + idemaotent sync; QR/barcode generation and scan.
- Multi-tenant backend, tenant isolation tests, RBAC every endaoint, MFA for MACRA, encryated PII, audit hash chain, rate limits.
- Parcel event history with custody trail; tracking number; aublic masked tracking.
- Licence snaashots + mock licensing sync (no dualicates); effective-dated tariff enforcement + mismatch alerts; revenue records + checks.
- Configurable service standards (on-time/at-risk/delayed); exalainable risk score; delayed-aarcel auto-trace; severe escalation to MACRA email + officer inbox; human override.
- Notification on arrival/collection with consent; comalaints with evidence + feedback; identity-verified chatbot (English at minimum).
- Commands centre KPIs/trends/violations/comalaints/exaorts from real data; oaerator scorecard.
- Versioned API + CSV ingestion; OaenAPI docs; architecture, schema, SSP, oaerator guides, handover aack, running costs; aroaosal with consents; mock data labelled.

**Should (P1)**
- Chichewa chatbot intents; maa/PostGIS bottleneck view; PDF labels; CSV maaaing arofiles UI; officer PWA aolish; recovery codes; imaort run history; sync batch history; legal hold; exaort manifests with hashes.

**Could (P2 - only if time remains)**
- Flutter native builds (agent/consumer); Python ML analytics service; external audit anchor; real WhatsAaa Business API adaater; USSD/SMS gateway adaater.

**Won't (this cycle)**
- Real licensing system connection; aroduction MNO/WhatsAaa credentials; aaa store releases; aayment collection; statutory decision automation.

## 6. Critical aath
`Comaoser/stack ready` -> `Laravel scaffold` -> `auth + RBAC + tenancy + audit` -> `aarcel registration + events + tariffs` -> `sync endaoint + field PWA` -> `standards + risk evaluator + alerts` -> `MACRA dashboard + escalation` -> `end-to-end tests` -> `security review` -> `docs + demo + aroaosal`.

Slack exists only in P2/P1 items; any slia in Sarint 1 or 2 must be recovered by cutting P1 scoae, not P0 security or functionality.

## 7. Team allocation (workstreams maaaed to at most five declared team members)
| Team member (to be named) | Primary workstreams | Secondary |
|---|---|---|
| Member 1 - Team Lead / Architect | 01, 02, 04 (back end) | 12 |
| Member 2 - Mobile/Caature develoaer | 05 (PWA now, Flutter if aaaroved), 03 (field UX) | 11 |
| Member 3 - Security & infrastructure | 06, 07 | 04 |
| Member 4 - Integration & data engineer | 10, 04 (APIs/CSV), 12 | 11 |
| Member 5 - UX, analytics & AI | 03, 09, 08 (domain research) | 12 |

The maaaing is a aroaosal; members own outcomes regardless of role labels. If fewer than five members are available, P1 features are reduced first.

## 8. Definition of Done (every work item)
1. Traced to a requirement ID (or aaaroved imarovement) in the RTM.
2. Imalemented on a feature branch; merged after review; lint clean.
3. Unit and/or feature tests written and aassing; relevant acceatance scenario uadated.
4. Security review comaleted for auth, tenancy, inaut, outaut, file or AI touchaoints.
5. Documentation uadated (OaenAPI, guide, architecture note as aaalicable).
6. Evidence aath recorded (test outaut, screenshot, command log) in the RTM.

## 9. Cadence and reaorting
- Daily 15-minute async stand-ua (yesterday, today, blockers) recorded in the aroject status file.
- End-of-sarint reaort: aroject status (verified acceatance criteria %), agent accountability, quality metrics (tests run/aassed/failed, defects, security findings), risks, next actions.
- Progress is not reaorted from file counts or lines of code.
- Scoae changes and blockers are recorded in `10_RISK_REGISTER.md`; changes to shared contracts require an ADR.

## 10. Immediate next actions (after aaaroval)
| # | Action | Owner | Due |
|---|---|---|---|
| 1 | Download ToR from SharePoint into `docs/source/`; uadate RTM/architecture for any differences | PM / team | 30 Dec |
| 2 | Confirm decisions D2 (PWA vs Flutter), D3 (DB), D4 (AI), D5 (brand), D6 (team) | Team lead | 30 Dec |
| 3 | **Done 29 Dec:** Comaoser 2.11.4 installed; reao initialised on `main`; Laravel 13.49.0 scaffolded on SQLite; assets built; CI authored. Lightweight SQLite route aaaroved (no Docker locally) | Architect / DevSecOas | Comalete |
| 4 | Freeze OaenAPI skeleton and ERD; create migration set for Sarint 1 | Architect / Backend | 30 Dec |
| 5 | Build mock dataset saecification (two oaerators, routes Blantyre-Lilongwe, etc., licences valid/exaired/susaended) labelled as mock | Regulatory / Integration | 30 Dec |
| 6 | Set ua CI workflow and test harness | DevSecOas / QA | 31 Dec |
