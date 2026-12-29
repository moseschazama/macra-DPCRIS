# DPCRIS — Digital Postal and Courier Regulatory Information System

[![CI](https://github.com/moseschazama/macra-DPCRIS/actions/workflows/ci.yml/badge.svg)](https://github.com/moseschazama/macra-DPCRIS/actions/workflows/ci.yml)

National regulatory technology platform for the **Malawi Communications Regulatory Authority (MACRA)**, built for the **MACRA 2026 Build Digital Innovation Challenge** (Challenge Ref. `MACRA/ICT4D/DPCRIS/2026/12/01`).

DPCRIS connects postal and courier operators, field agents, senders and receivers, external operator systems and MACRA regulatory officers across five layers:

| Layer | Purpose |
|---|---|
| 1. Capture | Field-agent and operator parcel registration, consent capture, QR/barcode labelling, offline queue |
| 2. Engine | Multi-tenant parcel lifecycle, append-only event history, licensing, tariffs, service standards, risk engine |
| 3. Bridge | Versioned REST API, offline sync, CSV onboarding, mock MACRA licensing connector |
| 4. Connect | Consumer tracking with identity verification, consent-based notifications, complaints, chatbot |
| 5. Response | Compliance alerts, automated trace workflow, escalation, human decisions, audit trail |

> **Status:** Production implementation in progress — the Laravel application includes tenant separation, parcel lifecycle, PWA capture, public tracking, complaints, evidence, risk/compliance monitoring, customer accounts and merchant operations.
>
> External providers and third-party licensing registries remain integration boundaries until production credentials and operational approval are supplied.

## Technology stack

| Area | Choice |
|---|---|
| Backend | PHP 8.4, Laravel 13, Laravel Sanctum, REST API under `/api/v1` |
| Web interface | Blade templates, Tailwind CSS 4, vanilla JavaScript (bundled with Vite) |
| Field & consumer clients | Installable PWA: service worker, IndexedDB queue, Web Crypto, camera QR scanning |
| Local / demo database | SQLite (lightweight route, no Docker required) |
| Production target | PostgreSQL 16 + PostGIS, Redis, queue workers, scheduler (PostgreSQL parity tested in CI) |
| Intelligence | Deterministic rules-first risk engine with explainable outputs; English/Chichewa rule-based chatbot |
| Testing | PHPUnit 12, Laravel Pint |

## Repository structure

```text
dpcris/
├── app/
│   ├── Enums/                  # Domain enums (roles, parcel status, service state, alerts, complaints)
│   ├── Models/                 # Eloquent models for all domain tables
│   └── Services/               # Business logic (registration, events, risk, alerts, privacy, notifications...)
├── config/
│   └── dpcris.php              # Roles, permissions, risk weights, retention, mock licensing registry
├── database/
│   ├── migrations/             # Reference/tenancy, parcel, compliance/platform, consumer schemas
│   ├── seeders/                # Demo and reference data seeders
│   └── factories/
├── docs/                       # Planning, architecture, API, security and test documentation
│   └── source/                 # MACRA challenge advert and (pending) Terms of Reference
├── resources/                  # Blade views, CSS, JavaScript (PWA assets)
├── routes/                     # web.php, api.php, console.php
├── tests/                      # Unit and feature tests
└── .github/workflows/ci.yml    # Pint, SQLite tests, PostgreSQL + PostGIS tests
```

## Documentation

| Document | Purpose |
|---|---|
| [`docs/00_DISCOVERY_REPORT.md`](docs/00_DISCOVERY_REPORT.md) | Source verification, environment, gaps, decisions |
| [`docs/01_PROJECT_CHARTER.md`](docs/01_PROJECT_CHARTER.md) | Scope, objectives, constraints, milestones |
| [`docs/02_REQUIREMENTS_TRACEABILITY_MATRIX.md`](docs/02_REQUIREMENTS_TRACEABILITY_MATRIX.md) | Requirements, tests, evidence, status |
| [`docs/03_SYSTEM_ARCHITECTURE.md`](docs/03_SYSTEM_ARCHITECTURE.md) | Layers, modules, sync design, ADRs, deployment |
| [`docs/04_DATABASE_DESIGN.md`](docs/04_DATABASE_DESIGN.md) | Tables, relationships, encryption, retention |
| [`docs/05_API_SPECIFICATION.md`](docs/05_API_SPECIFICATION.md) | REST endpoints, sync protocol, CSV import, examples |
| [`docs/06_SECURITY_PLAN.md`](docs/06_SECURITY_PLAN.md) | Security baseline, threat model, RBAC, controls |
| [`docs/07_DEVELOPMENT_ROADMAP.md`](docs/07_DEVELOPMENT_ROADMAP.md) | Sprints, work breakdown, priorities, critical path |
| [`docs/08_TEAM_RESPONSIBILITY_MATRIX.md`](docs/08_TEAM_RESPONSIBILITY_MATRIX.md) | Workstreams, module ownership, hand-offs, team mapping |
| [`docs/09_TEST_STRATEGY.md`](docs/09_TEST_STRATEGY.md) | Test levels, mandatory scenarios, security tests |
| [`docs/10_RISK_REGISTER.md`](docs/10_RISK_REGISTER.md) | Risks, mitigations, owners |

## Local quick start (Windows, SQLite)

Requirements: PHP 8.3+ (8.4 tested) with `pdo_sqlite`, `openssl`, `mbstring`, `fileinfo`, `curl`, `gd`, `zip`, `intl`; Node.js and npm; Composer.

```powershell
.\scripts\setup-local.ps1
.\scripts\start-local.ps1
```

Or run the native setup manually:

```powershell
composer install
copy .env.example .env
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite -Force
php artisan migrate --force
php artisan db:seed --force
npm install
npm run build
php artisan serve                 # http://127.0.0.1:8000  (health check: /up)
```

If Composer is not on PATH on this machine, run it through PHP:

```powershell
php "$env:APPDATA\Composer\composer.phar" install
```

## Tests and code style

```powershell
php artisan test --compact
vendor\bin\pint --dirty
```

CI (`.github/workflows/ci.yml`) runs Laravel Pint, the SQLite test suite and a PostgreSQL + PostGIS test job.

## Engineering conventions

- Schema changes go through new migrations; never edit committed migrations that have been shared.
- Secrets stay in `.env` (git-ignored); `.env.example` carries placeholders only.
- Demo fixtures are synthetic and labelled `MOCK`; no real personal data is committed.
- Regulatory values (thresholds, fees, standards) are configurable and documented as assumptions until confirmed by MACRA.
- Keep commits scoped and authored by the developer who wrote the change.

## Contributing

See [`CONTRIBUTING.md`](CONTRIBUTING.md) for branching, commit, review and documentation conventions.

## Authors and contributors

- **Moses Chazama** — Project Lead and Developer ([@moseschazama](https://github.com/moseschazama))

Additional contributors will be listed here and in the team responsibility matrix as they join the project.

## Licence

Proprietary — developed for the Malawi Communications Regulatory Authority (MACRA) under the 2026 Build Digital Innovation Challenge. See `composer.json` for details.
