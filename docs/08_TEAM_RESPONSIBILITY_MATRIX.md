# Team Responsibility Matrix - DPCRIS

- **Version:** 0.2 (29 December 2026)
- **Purpose:** Define the 12 delivery workstreams, their responsibilities, decision rights and hand-offs, and map them onto MACRA's maximum of five declared team members.
- **Operating rule:** Contributors work against approved contracts (module map, ERD, OpenAPI specification, design system). No one changes a shared contract unilaterally; changes go through an Architecture Decision Record reviewed by the Lead Engineer and, for security matters, the Security Lead.

## 1. Workstreams, deliverables and authority

| Role | Focus | Core responsibilities | Key deliverables |
|---|---|---|---|
| 01 Project Lead | Delivery management | Roadmap, backlog, dependency and blocker management, sprint reviews, status reporting, RTM ownership, submission logistics | Project charter, roadmap, work breakdown, sprint plans, risk register, status reports, RTM, delivery checklist, submission record |
| 02 Lead Engineer | Architecture and technical authority | Architecture, module boundaries, database design, API standards, ADRs, code review, integration contracts, deployment architecture | `03_SYSTEM_ARCHITECTURE.md`, ADRs, `04_DATABASE_DESIGN.md`, `05_API_SPECIFICATION.md`, OpenAPI document, architecture sign-off |
| 03 Product Designer | UX and UI | User journeys, information architecture, design system, page layouts, responsive and accessible interfaces, field-agent usability | Design tokens, journey maps, component library, page designs for capture, operator, consumer and MACRA views |
| 04 Backend Engineer | Laravel platform | Services, controllers, models, migrations, parcel and event logic, tariff and licence logic, auth, RBAC, notifications, complaints, audit hooks, API validation | Migrations, models, services, policies, controllers, routes, feature tests |
| 05 Mobile Engineer | Client applications | Field capture PWA and consumer PWA (offline storage, background sync, QR/barcode scanning, delivery evidence capture) | Field PWA, consumer PWA, offline queue and sync client, mobile test notes |
| 06 Security Lead | Security and privacy | SSP, threat model, IAM/RBAC review, MFA, encryption standards, tenant isolation review, API and upload security, audit security, security sign-off | `06_SECURITY_PLAN.md`, threat model, security test report, vulnerability register, remediation report |
| 07 DevSecOps Engineer | Infrastructure and delivery pipeline | Environment separation, TLS and reverse proxy, firewall policy, monitoring and logging, backups, disaster recovery, CI/CD, deployment hardening | Deployment and backup/restore scripts, CI workflow, infrastructure note, monitoring configuration, infrastructure security report |
| 08 Regulatory Analyst | Postal and courier domain | Interpretation of the advert/ToR and Communications Act references, licensing workflow rules, compliance rules, tariff verification, service-standard parameters, complaint escalation, reporting definitions | Regulatory requirements catalogue, rule catalogue, licensing sync requirements, tariff and revenue definitions, regulatory reporting specification |
| 09 Data & Intelligence Engineer | Risk engine and analytics | Rules-first delay-risk engine, anomaly detection, operator performance analytics, compliance indicators, configurable thresholds, English/Chichewa chatbot, explainable outputs | Risk scoring engine, rule catalogue, explanation schema, analytics queries, chatbot service, explainability documentation |
| 10 Integration Engineer | APIs and data exchange | Versioned API framework, operator ingestion endpoints, CSV import engine, mapping and validation, retry and idempotency, mock MACRA licensing connector, API authentication | API integration framework, CSV importer, mapping guide, mock licensing connector, sample operator datasets, integration test report |
| 11 QA Engineer | Verification | Test strategy, acceptance criteria review, functional, integration, regression, API, security, offline, tenant, RBAC and database testing, defect tracking | `09_TEST_STRATEGY.md`, automated test suites, defect reports, regression evidence, acceptance report, release recommendation |
| 12 Documentation Lead | Documentation and release | Architecture, API and database documentation, installation/configuration guides, user manuals, field-agent quick-start, operator onboarding kit, handover package | Installation and deployment guide, operator onboarding kit, field-agent quick-start, running-cost model, handover package |

## 2. Module ownership

| Module | Accountable | Lead implementers | Contributors | Security reviewer | Independent verifier |
|---|---|---|---|---|---|
| M1 Field Capture & Offline Sync | Mobile Engineer | Mobile Engineer (client), Backend Engineer (sync API) | Product Designer (field UX), Security Lead (device/token security), Integration Engineer (batch contract) | Security Lead | QA Engineer |
| M2 Parcel & Event Engine | Backend Engineer | Backend Engineer | Lead Engineer (schema/contract), Regulatory Analyst (lifecycle semantics), Integration Engineer (ingestion) | Security Lead | QA Engineer |
| M3 Identity, Tenancy & Access | Backend Engineer | Backend Engineer | Security Lead (policy, MFA, crypto), Lead Engineer (design), DevSecOps Engineer (secrets/sessions) | Security Lead | QA Engineer |
| M4 Licensing, Tariff & Revenue Assurance | Regulatory Analyst | Backend Engineer (logic), Integration Engineer (connector/import) | Lead Engineer (effective dating), Security Lead (audit) | Security Lead | QA Engineer |
| M5 Service Standards & Risk Intelligence | Data & Intelligence Engineer | Data & Intelligence Engineer (rules/explainability), Backend Engineer (evaluator/persistence) | Regulatory Analyst (parameters), Lead Engineer (scheduling), Security Lead | Security Lead | QA Engineer |
| M6 Integration Bridge | Integration Engineer | Integration Engineer | Backend Engineer (shared services), Lead Engineer (OpenAPI), Security Lead (API auth/rate limits) | Security Lead | QA Engineer |
| M7 Consumer Connect | Backend Engineer | Backend Engineer (APIs/services), Mobile Engineer (consumer PWA), Data & Intelligence Engineer (chatbot) | Product Designer (UX), Regulatory Analyst (complaint workflow), Security Lead (verification privacy) | Security Lead | QA Engineer |
| M8 Regulatory Command Centre | Product Designer | Backend Engineer (queries/APIs), Mobile Engineer (officer inbox PWA) | Data & Intelligence Engineer (analytics/explanations), Regulatory Analyst (definitions), Lead Engineer (exports) | Security Lead | QA Engineer |
| Security controls | Security Lead | Security Lead | Lead Engineer, Backend Engineer, Mobile Engineer, DevSecOps Engineer | Security Lead | QA Engineer |
| Infrastructure & CI/CD | DevSecOps Engineer | DevSecOps Engineer | Lead Engineer, Backend Engineer | Security Lead | QA Engineer |
| Test suites & acceptance | QA Engineer | QA Engineer | Backend Engineer, Mobile Engineer, Integration Engineer | Security Lead | QA Engineer |
| Documentation & handover | Documentation Lead | Documentation Lead | All contributors supply module notes | Security Lead (security documentation) | Project Lead |

**Disagreement rule:** the module's accountable role decides within approved contracts; contract changes escalate to the Lead Engineer; security objections are decided by the Security Lead and are binding; scope conflicts are decided by the Project Lead with the RTM as arbiter.

## 3. Hand-off contracts

| From -> To | Artefact | Acceptance |
|---|---|---|
| 01/08 -> all | Prioritised backlog items with requirement IDs and acceptance criteria | Reviewed at sprint planning |
| 02 -> 04/05/10 | ERD, OpenAPI skeleton, module specifications, ADRs | Approved architecture baseline |
| 03 -> 04/05 | Design tokens, component specifications, page flows | Traceability to requirements |
| 04 -> 05/10 | Working endpoints and reference data | Contract checks and OpenAPI examples pass |
| 04/05/10 -> 06 | Build for security review | Checklist completed; findings triaged |
| 04/05/10 -> 11 | Testable build, test notes, seeded data | Entry criteria met; tests run |
| 06 -> 01/11 | Security test report, vulnerability register, sign-off | High and critical findings at zero for release |
| 11 -> 01 | Acceptance report and release recommendation | Mandatory scenarios pass with evidence |
| 11/06 -> 12 | Test reports, SSP, as-built notes | Documentation reflects the tested build |
| 12 -> 01 | Handover package, running-cost projections, proposal pack | Document checklist complete |
| 01 -> MACRA | Proposal email and any prototype/repository submission required by the ToR | Sent before 10 January 2027, 10:00, with confirmation |

## 4. Mapping to the MACRA team limit (maximum five members)

| Team member | Primary roles | Secondary roles |
|---|---|---|
| Member 1 - Team Lead / Architect | 01 Project Lead, 02 Lead Engineer | 04 Backend Engineer, 12 Documentation Lead |
| Member 2 - Client Developer | 05 Mobile Engineer, 03 Product Designer | 11 QA Engineer |
| Member 3 - Security & Infrastructure | 06 Security Lead, 07 DevSecOps Engineer | 04 Backend Engineer |
| Member 4 - Integration & Domain | 10 Integration Engineer, 08 Regulatory Analyst | 04 Backend Engineer |
| Member 5 - Data & Quality | 09 Data & Intelligence Engineer, 11 QA Engineer | 12 Documentation Lead |

When the team is smaller than five, the Project Lead records which member owns each remaining role in the project status report.

## 5. Escalation path

1. Blocker or contract conflict: the Project Lead records it in the risk register and assigns an owner and date.
2. Technical design conflict: the Lead Engineer decides after consulting affected contributors; the decision is recorded as an ADR.
3. Security concern: the Security Lead decides; if unresolved, the release is blocked by default.
4. Regulatory uncertainty: the Regulatory Analyst records the item as CONFIGURABLE or TOR-PENDING; no one invents a legal value.
5. Priority conflict or scope cut: the Project Lead with the Lead Engineer; P0 security and functionality are never traded for P1 polish.
