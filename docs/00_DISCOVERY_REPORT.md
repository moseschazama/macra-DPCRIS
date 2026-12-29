# DPCRIS Discovery Report

> **Update, 29 December 2026 (later the same day):** the detailed Terms of Reference and the dataset are now available in the project folder (`DCPRIS COMPREHENSIVE TERMS OF REFERENCE.pdf`, `TRACK 1 WORKFLOW.pdf`, `DPCRIS DUMMY DATA.xlsx`). Section 1 below records the earlier discovery state and is kept for history. **The current requirement baseline is `02_REQUIREMENTS_TRACEABILITY_MATRIX.md`, which maps every ToR item (P1-01 to X-10) to the code that exists.** The system is built: public site, customer and merchant portals, field-agent PWA and mobile app, operator portal, MACRA command centre, JSON API and automated tests. Fees, revenue reconciliation, report export, QR labels and officer mobile alerts are still open.

- **Date of discovery:** 29 December 2026
- **Prepared by:** Moses Chazama (Project Lead)
- **Sources inspected:** MACRA 2026 Build Digital Innovation Challenge advert (9 pages, downloaded from macra.mw and saved at `docs/source/MACRA_DPCRIS_Challenge_Advert_2026-12-11.pdf`); public MACRA challenge page; public notices corroborating the challenge; detailed ToR link `https://bit.ly/4jpcNKe`.

## 1. Source status

| Source | Status | Notes |
|---|---|---|
| MACRA 2026 Build Digital Innovation Challenge advert (PDF, 9 pages) | **Retrieved and read in full** | Primary authority for this planning pack. Challenge Ref. `MACRA/ICT4D/DPCRIS/2026/12/01`, issued 11 Dec 2026. |
| Detailed Terms of Reference (ToR) | **RETRIEVED (update)** | The earlier link failed. The ToR PDF and the TRACK 1 workflow/dataset PDF were supplied and are read in full. Requirement IDs P1-01 to X-10 are now the baseline in `02_REQUIREMENTS_TRACEABILITY_MATRIX.md`. The original failure is kept below for history. |
| Supplied two-page announcement summary | Available in the prompt only | Consistent with the advert; the advert is treated as the authoritative version. |
| MACRA challenge web page | Read via search results | Confirms prizes, submission email and ToR link. |

**Consequence:** Everything in this planning pack that is sourced from the advert is marked `AD`. Items that depend on the unreachable ToR are marked `TOR-PENDING` and must not be presented as confirmed MACRA requirements. In particular, the advert names **Eight Functional Core Modules** but does **not enumerate them**; the eight-module map below is a **provisional engineering interpretation** and must be reconciled with the ToR before the architecture is frozen.

## 2. What the advert establishes (verified)

### 2.1 Legal and policy basis
- Communications Act: s.6(1) (regulatory mandate), s.167 (technology-enabled monitoring), s.168 (licensees must provide interface points).
- Data Protection Act, 2024 of Malawi applies.
- Mandatory System Security Plan (SSP) with data-flow maps, threat models and verified cryptographic implementation details.

### 2.2 Scope
A single, multi-tenant, fully connected national platform processing the **Minimum Parcel Data Set**: system-generated IDs, route details, weight bands, applied tariffs, sender/receiver contacts, licensing snapshots, revenue balances and notification tracking, delivered across the five layers:

1. **The Capture** - secure Android agent app; parcel fields, sender/receiver contacts, notification consent; QR/barcode generation and scanning; offline-first recording of lifecycle events (registered, dispatched, in transit, arrived, collected); automatic background sync with retry; no data loss or duplication.
2. **The Engine** - tenant isolation; compliance processing (licence/fee snapshots, revenue assurance, effective-dated tariff enforcement); code-free service-standards engine (delivery-time commitments by route and service type; on-time / at-risk / delayed).
3. **The Bridge** - versioned APIs and validated CSV import mapping varied operator formats to a uniform schema; mock MACRA licensing connector returning valid, expired or suspended credentials without duplicates.
4. **The Connect** - automated SMS/WhatsApp/email alerts to senders and receivers on arrival and collection; identity-verified AI chatbot (English required, Chichewa desirable); Android and iOS consumer apps for tracking, consent, complaints with evidence uploads and satisfaction scores.
5. **The Response** - real-time command-centre dashboard (sector KPIs, operator trends, violation tracking, complaint evidence exports); explainable AI guardrails (auto-trace for minor delays on configurable thresholds, escalation of serious violations to human officers via email and an independent custom mobile app; all AI actions logged, transparent and human-overridable).

### 2.3 Security and privacy baseline
Data minimisation; explicit consent logging for notifications; identity checks before showing personal parcel records; retention and anonymisation; RBAC on every endpoint; MFA for MACRA officers; encryption in transit and at rest including on-device field storage; rate limiting; immutable, tamper-proof audit log of logins, data changes and AI actions.

### 2.4 Deliverables
(a) working end-to-end system across all five layers using mock operator datasets and simulated external services; (b) documented source code with deployment/running instructions; (c) System Architecture Document, uniform data schema definitions, interactive OpenAPI docs; (d) final SSP; (e) operator materials (agent quick-start guides, in-app help, integration onboarding kits); (f) handover framework (requirements traceability matrix with acceptance evidence, configuration scripts, backup/restore routines, running-cost projections).

### 2.5 Evaluation weights
| Dimension | Weight |
|---|---:|
| Full system functionality | 25% |
| Security, privacy and technical reliability | 20% |
| Compliance, regulatory logic and intelligent alerting | 15% |
| UX and interface design | 15% |
| Integration and documentation | 15% |
| Code quality and live demonstration | 10% |

### 2.6 Submission and commercial terms
- Deadline: **10 January 2027, 10:00 hours**; email `ict4development@macra.mw`; subject line as given in the advert.
- Proposal inclusions: technical specifications and framework architecture; security/privacy-by-design outline; API integration approach; design methodology for the tracking module and event-driven AI notification engine; written consent from every team member including the leader.
- Eligibility: teams of up to five; Malawian citizens or legal residents aged 18+; at least one member with coding/advanced systems engineering experience; no organisers, judges or immediate family.
- IP: competition outputs assigned to MACRA; pre-existing IP retained but licensed to MACRA on a perpetual, irrevocable, worldwide, royalty-free, non-exclusive basis; independent security assessment before production with mandatory remediation of high-risk findings.
- Post-challenge: schedule of running costs, dependencies and cloud licences.
- Prizes: MWK 50m winner, 10m runner-up, 5m second runner-up, 1m each for positions 4-7, payable on successful validation and formal handover acceptance.

## 3. Missing information (must come from the ToR or MACRA)

| ID | Missing item | Impact if unresolved |
|---|---|---|
| TOR-PENDING-01 | Exact enumeration and scope of the **eight functional core modules** | Module boundaries and RTM ownership remain provisional |
| TOR-PENDING-02 | Detailed API specifications expected by MACRA (endpoints, auth, payload formats) | API layer may need rework |
| TOR-PENDING-03 | Mock operator datasets and integration scenarios | Import formats and demo data are assumed |
| TOR-PENDING-04 | Prescribed technology or deployment constraints | Stack choice (PWA vs Flutter, Docker, PostgreSQL) unconfirmed |
| TOR-PENDING-05 | Acceptance criteria per module and detailed proposal format | RTM evidence column cannot be finalised |
| TOR-PENDING-06 | Whether a running prototype must accompany the 10 Jan proposal or only follow shortlisting | Determines whether the 9 Jan prototype deadline is hard |
| TOR-PENDING-07 | Platform and distribution requirements for the "independent custom mobile app" used for officer escalation | Affects Layer 5 mobile deliverable |
| TOR-PENDING-08 | Any prescribed uniform data schema field names/codes | DB and API schema may need mapping |
| TOR-PENDING-09 | Statutory fee, licence category, tariff and service-standard parameters (or confirmation that they are configurable) | Regulatory logic must ship fully configurable by default |

**Action required from the team:** sign in to the SharePoint ToR folder (`https://bit.ly/4jpcNKe`) and save every document into `docs/source/`. This pack should then be revised before architecture sign-off.

## 4. Local engineering environment

| Tool | Status | Consequence |
|---|---|---|
| PHP 8.4.27 (CLI, ZTS) | Installed | Meets Laravel 13 requirement (PHP >= 8.3). Loaded extensions include openssl, pdo_sqlite, pdo_mysql, gd, intl, zip, mbstring, fileinfo, curl. **`pdo_pgsql` and `redis` are NOT loaded.** |
| Composer | **Not installed** | Must be installed (or the Laravel skeleton copied); needed for `composer install`. |
| Node.js v26.13.1 / npm 11.20.0 | Installed | Vite/Tailwind/Livewire asset pipeline is viable. |
| Python 3.13.17 (PyMuPDF available) | Installed | PDF extraction and optional analytics service are viable. |
| Git 2.56.0 | Installed | Repository initialisation and branching are viable. |
| PostgreSQL + PostGIS | **Not installed** | Production design remains PostgreSQL/PostGIS, but local execution needs Docker, a portable PostgreSQL build, or a temporary SQLite dev fallback. PostGIS is required for the map innovation only. |
| Docker | **Not installed** | Docker Compose deployment artefacts can be authored, but cannot be tested on this machine until Docker Desktop/WSL2 is installed. |
| Flutter / Android SDK | **Not installed** | A Flutter field and consumer app cannot be built or demonstrated here within the deadline without a large toolchain install. |
| Existing Laravel codebase | `C:\Users\user\Desktop\AgriTech` (Laravel 13.8, PHPUnit 12, Reverb, dompdf; separate unrelated git repo with one uncommitted seeder change) | Reference only for Laravel 13 conventions and locally vendored packages. **Must not be modified, committed into, or reused as DPCRIS code.** |

## 5. Repository position

No DPCRIS repository exists. Proposed root: `C:\Users\user\Desktop\DPCRIS` (this planning pack is the first content). Proposed initial structure, pending approval:

```
DPCRIS/
  docs/                     # this planning pack, SSP, API docs, guides
  docs/source/              # MACRA advert and (once supplied) ToR documents
  app/ bootstrap/ config/ database/ public/ resources/ routes/ tests/   # Laravel 13 application (after approval)
  mobile/                   # Flutter apps if the Flutter route is approved (after approval)
  deploy/                   # Dockerfiles, compose files, nginx/TLS config, backup scripts
  docs/openapi.yaml         # OpenAPI 3.1 contract
```

## 6. Decisions requested before implementation

| # | Decision | Recommended option | Reason |
|---|---|---|---|
| D1 | Supply the ToR | Team downloads the SharePoint folder into `docs/source/` | Only way to close TOR-PENDING-01..09 |
| D2 | Field-agent and consumer app delivery route | **PWA-first** (installable, offline via service worker + IndexedDB, camera QR scanning) with the same REST API ready for Flutter clients; Flutter only if the toolchain is installed and time permits | Flutter/Docker are absent; 12 days remain before the proposal deadline. A PWA is demonstrable now on Android (and iOS) and satisfies offline-first behaviour; it is **not** a native APK and should be labelled honestly unless Flutter is delivered. |
| D3 | Local database for development | **Approved (29 Dec 2026): lightweight route - SQLite for local development, tests and demo; no Docker required locally.** PostgreSQL 16 + PostGIS remains the production target and is exercised by the CI PostgreSQL job and deployment documentation. PostGIS-only map features degrade to a table-based district view on SQLite and are labelled accordingly | Local PHP lacks `pdo_pgsql`; schema and queries stay portable; CI tests PostgreSQL parity where a runner is available |
| D4 | AI risk engine implementation | Rules-first explainable engine in Laravel with configurable thresholds; optional Python analytics service only if time permits | Deterministic, testable, auditable, no external model dependency or data leakage |
| D5 | Working brand | Use "DPCRIS" as the system name; "MTSANJE" only as an optional working brand after name availability check | Avoid unverified name claims |
| D6 | Team composition and consents | Confirm up to five named members, roles and signed consent wording | Mandatory proposal inclusion |

## 7. Sprint 0 update (29 December 2026)

- **Decisions recorded:** D2 approved - PWA-first, API-first client route (Flutter deferred; same API remains ready for Flutter clients). D3 approved - lightweight local route using SQLite; **Docker not used** for development or demonstration (Docker Desktop was installed during setup but is not part of the workflow; it may be uninstalled). PostgreSQL 16 + PostGIS remains the production target, tested in CI where available.
- **Tooling completed:** Composer 2.11.4 installed at `%APPDATA%\Composer\composer.phar`; Laravel Framework 13.49.0 scaffolded into `C:\Users\user\Desktop\DPCRIS`; SQLite database created; application key generated; npm dependencies installed and assets built; Git repository initialised on branch `main`.
- **Verification:** default test suite passes (2 tests, 2 assertions); CI workflow authored at `.github/workflows/ci.yml` (Pint, SQLite tests, PostgreSQL + PostGIS tests); health route `/up` is available.
- **Still blocked:** ToR documents have not yet been saved into `docs/source/` (only the advert PDF is present). TOR-PENDING-01..09 remain open.
