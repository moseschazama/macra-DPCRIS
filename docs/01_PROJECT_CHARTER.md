# Project Charter - DPCRIS

> **Update, 29 December 2026:** the Terms of Reference and dataset are received. The charter scope below now follows the ToR layers and requirement IDs. Implementation status per requirement is in `02_REQUIREMENTS_TRACEABILITY_MATRIX.md`; the API contract is in `05_API_SPECIFICATION.md`.

## 1. Project identity
- **Project name:** Digital Postal and Courier Regulatory Information System (DPCRIS)
- **Working brand (optional, unverified):** MTSANJE - Digital Postal & Courier Intelligence Platform
- **Client / authority:** Malawi Communications Regulatory Authority (MACRA)
- **Challenge reference:** MACRA/ICT4D/DPCRIS/2026/12/01 (advert issued 11 December 2026)
- **Delivery model:** Team-based delivery across 12 specialist workstreams, mapped to at most five declared team members and coordinated by the Project Lead
- **Proposal submission:** on or before 10 January 2027, 10:00 hours, to ict4development@macra.mw
- **Owner and author:** Moses Chazama, individual entrant (account `moseschazama`)
- **Source repository:** https://github.com/moseschazama/macra-DPCRIS
- **Authorship rule:** every commit in this repository is authored by the owner. No AI tool, code generator or other automated service is listed as an author, co-author or contributor. Run `git log --format="%an <%ae>"` to confirm.

### 1.1 System addresses

| Address | Purpose | Notes |
|---|---|---|
| `http://127.0.0.1:8000` | Local web application | Start with `php artisan serve`. Demo use only. |
| `/login` | Sign-in for all four portals | One form, role detected from the account |
| `/macra` | MACRA command centre | MACRA Admin and MACRA Officer; TOTP code required |
| `/operator` | Operator portal | Operator Administrator, Branch Manager, Agent |
| `/agent` | Field-agent workspace (installable PWA) | Offline queue, capture, sync |
| `/account` | Customer account | Parcels, addresses, complaints |
| `/track` | Public tracking | Code-verified result for the receiver |
| `/api/v1` | Versioned JSON API | Token auth. Agent, connector and public groups. |
| `https://dpcris.mw/track/{trackingNo}` | Address written inside QR labels | Demo domain. It is not live; change the host in `.env` before printing real labels. |

Addresses are recorded here only when they exist or are produced by the code. Any production host is added after deployment and approval.

## 2. Purpose
Build one integrated, multi-tenant national platform that links postal and courier operators, their field agents, senders and receivers, external operator systems and MACRA regulatory officers. The platform combines operational parcel tracking with licensing visibility, financial assurance, compliance monitoring, consumer protection and explainable regulatory alerting, as required by the MACRA advert and (once retrieved) the detailed Terms of Reference.

DPCRIS is **not** a courier management application. It is a regulatory technology platform whose functionality is judged across five connected layers: Capture, Engine, Bridge, Connect and Response.

## 3. Objectives (SMART)
1. Deliver a working, demonstrable end-to-end flow from an offline field registration through a verified parcel lifecycle to a MACRA regulatory alert and human disposition, using mock operator data and simulated external services, by 9 January 2027.
2. Enforce security and privacy by design: RBAC on every endpoint, MFA for MACRA officers, tenant isolation, encryption in transit and at rest, rate limiting, consent logging and a tamper-evident audit trail.
3. Implement the compliance logic: effective-dated tariff enforcement, licence snapshots, revenue assurance checks, configurable service standards and explainable risk alerts with human override.
4. Produce all six mandatory deliverables: working system, documented source code, engineering documentation, SSP, operator materials and handover framework.
5. Submit a complete proposal in the exact required format before the deadline, including written team consents.

## 4. Scope
### 4.1 In scope (advert-derived)
- **Layer 1 - Capture:** field-agent application for parcel registration (sender/receiver contacts, notification consent), QR/barcode generation and scanning, offline-first lifecycle events (registered, dispatched, in transit, arrived, collected), automatic background sync with retry and duplicate prevention.
- **Layer 2 - Engine:** multi-tenant backend; operator, branch, agent and parcel management; append-only parcel event history; licensing snapshots; effective-dated tariff enforcement; revenue assurance; configurable service standards producing on-time / at-risk / delayed states.
- **Layer 3 - Bridge:** versioned REST API, validated CSV ingestion with mapping to the uniform DPCRIS schema, mock MACRA licensing connector.
- **Layer 4 - Connect:** tracking portal, sender/receiver notifications (SMS/WhatsApp/email via driver interfaces), identity-verified tracking assistant (English; Chichewa desirable), consent preferences, complaints with evidence uploads, satisfaction feedback, consumer apps (Android/iOS).
- **Layer 5 - Response:** MACRA command-centre dashboard with sector KPIs, operator trends, violation tracking, complaint evidence exports, explainable alerts, auto-trace and human escalation including officer notification by email and mobile channel.
- **Cross-cutting:** security controls, audit trail, data retention/anonymisation, API documentation, operator onboarding materials, handover pack, running-cost projections.

### 4.2 Out of scope for the competition build
- Live connections to real mobile network operators, WhatsApp Business API, or email/SMS gateways (provider interfaces are implemented; demo uses simulator/log drivers unless credentials exist).
- Real integration with MACRA's production licensing database (mock connector only, clearly labelled).
- Native app-store publication (builds/demo packages only; distribution route to be confirmed).
- Statutory decision-making: the platform supports officers; it does not issue, suspend or penalise licences itself.
- Payment collection from consumers.

### 4.3 Explicit non-claims
- No mock integration is described as production integration.
- No fabricated metrics are displayed as live data. Demo/seeded data is labelled as such.
- Regulatory thresholds, tariffs, licence categories and statutory penalties are **configurable and pending MACRA confirmation**; none are asserted as law.

## 5. Stakeholders and users
| User group | Primary needs |
|---|---|
| MACRA regulatory officers (incl. compliance and investigation) | Sector KPIs, operator performance, alerts, violation and complaint investigation, evidence export, audit oversight |
| Courier operator administrators and branch managers | Manage branches/agents, tariffs, service standards, monitor own parcels and compliance |
| Field agents (non-technical) | Fast offline parcel registration, QR/barcode capture, simple status updates, automatic sync |
| Senders and receivers | Tracking, arrival/collection alerts, consent control, complaints with evidence, satisfaction feedback |
| External operator systems | Versioned API, CSV import, idempotent submission, clear error handling |
| Engineering team and future maintainers | Clear architecture, tests, docs, reproducible deployment |

## 6. Success criteria and judging alignment
| Judging dimension | Weight | Charter success criterion |
|---|---:|---|
| Full system functionality | 25% | All 12 acceptance scenarios in `09_TEST_STRATEGY.md` pass on the integrated system; all five layers demonstrated live |
| Security, privacy and reliability | 20% | SSP controls implemented and tested; tenant isolation, RBAC, MFA, encryption, audit chain verified |
| Compliance, regulatory logic and intelligent alerting | 15% | Tariff, licence, revenue, service-standard and explainable risk/escalation logic demonstrated with evidence |
| UX and interface design | 15% | Field flow usable on a phone in under 60 seconds per registration; MACRA dashboard readable without training |
| Integration and documentation | 15% | OpenAPI docs, CSV mapping, onboarding kit and architecture/DB/API docs complete and testable |
| Code quality and live demonstration | 10% | Automated tests green, modular Laravel code, rehearsed 10-minute demonstration script |

Development priorities follow these weights: functionality and security first; visual polish only after the backend, offline sync and controls work.

## 7. Constraints
- **Time:** proposal due 10 January 2027 10:00; 12 calendar days from discovery. Prototype target 9 January 2027.
- **Team:** MACRA allows at most five human team members; workstreams in this pack map onto those members and must be declared.
- **Toolchain:** PHP 8.4, Composer 2.11.4, Node 26 and Laravel 13.49 are available locally on SQLite. Flutter and PostgreSQL/PostGIS are not installed; per decision D3 the local/demo route is lightweight (SQLite, no Docker), with PostgreSQL + PostGIS as the production target exercised in CI (see `00_DISCOVERY_REPORT.md`).
- **ToR unavailable** at the time of writing; requirements traced to the advert are provisional until reconciled.
- **IP:** outputs vest in MACRA; pre-existing IP licensed to MACRA. No third-party code with incompatible licences may be introduced.
- **Data:** Malawi Data Protection Act, 2024; personal data minimisation and consent.
- **Client delivery route (D2):** installable PWA-first for field agents and consumers, sharing the versioned REST API; Flutter native clients are deferred and must not be claimed as delivered unless built and tested.

## 8. Governance and ways of working
- **Project Lead (Project Manager):** backlog, sprint plans, status reporting, risk register, delivery checklist.
- **Lead Engineer (Chief Software Architect):** architecture decisions, module boundaries, interface contracts, code review authority.
- **Security Lead (Chief Security Engineer):** independent authority to reject insecure implementations.
- **QA Engineer:** independent verification; no module is "done" without test evidence.
- **Change control:** any change to a shared contract (schema, API path, event types) requires an architecture decision record reviewed by Lead Engineer (and Security Lead for security-affecting changes).
- **Definition of Done:** requirement traced; implementation merged; unit and relevant feature tests pass; security review completed; documentation updated; acceptance evidence recorded in the RTM.
- **Report cadence:** end-of-sprint status report using the template in the master brief (progress by verified acceptance criteria, not files or lines of code).

## 9. High-level milestones
| Milestone | Date | Exit criterion |
|---|---|---|
| M0 Discovery and planning pack | 29-30 Dec 2026 | This pack reviewed; ToR obtained; decisions D1-D6 taken |
| M1 Architecture and contracts frozen | 30 Dec 2026 | ERD, OpenAPI skeleton, module map, security design approved |
| M2 Core parcel lifecycle and tenant isolation working | 2 Jan 2027 | Register -> dispatch -> transit -> arrive -> collect via API; tenant tests pass |
| M3 Capture app offline sync and Bridge ingestion working | 4 Jan 2027 | Offline events sync idempotently; CSV import; mock licensing sync |
| M4 Connect and Response features working | 6 Jan 2027 | Notifications, chatbot verification, complaints, dashboard, alerts, escalation |
| M5 Security hardening and QA complete | 8 Jan 2027 | Mandatory scenarios pass; audit chain verification; SSP final |
| M6 Documentation, demonstration and proposal submitted | 9-10 Jan 2027 | Six deliverables packaged; proposal emailed before 10:00 on 10 Jan |

## 10. Deliverables
1. Working DPCRIS web platform (Laravel 13) covering all five layers.
2. Field-agent application build (delivery route per decision D2) and consumer application build.
3. MACRA command-centre dashboard and operator portal.
4. Parcel tracking, QR/barcode and offline synchronisation implementation.
5. Multi-tenant backend with licensing, tariff, revenue assurance and service-standards engines.
6. Versioned API, CSV ingestion and mock MACRA licensing connector.
7. Notification infrastructure with consent enforcement.
8. Complaints, evidence and satisfaction management.
9. Explainable alerting and AI action logging.
10. Automated test suite and acceptance test report.
11. System Architecture Document, Database Design, API Specification (OpenAPI), Security Plan/SSP.
12. Operator onboarding kit and field-agent quick-start guide.
13. Deployment, backup/restore procedures and running-cost projections.
14. Final handover package and the emailed proposal.

## 11. Assumptions
- The 10 January 2027 deadline applies to the proposal; the full working system must exist early enough to be demonstrated in a live final and/or included as a prototype link (TOR-PENDING-06).
- Mock operator datasets may be constructed by the team where MACRA has not supplied them (TOR-PENDING-03).
- Configurable regulatory parameters are acceptable where the advert gives no values.
- The demo environment can access the internet for email delivery; SMS/WhatsApp are simulated with logged/simulated deliveries unless credentials are supplied.

## 12. Approval
This charter is effective on approval by the Project Manager and Chief Software Architect. Implementation begins only after approval of this pack and decisions D1-D6.
