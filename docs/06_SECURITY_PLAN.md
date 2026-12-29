# System Security Plan (SSP) - DPCRIS

- **Version:** 0.1 planning baseline (29 December 2026) - final SSP to be issued at delivery (AD-DEL-04)
- **Owner:** Security Lead, with DevSecOps Engineer for infrastructure controls
- **Authority:** Security Lead may reject insecure implementations. A control is "implemented" only when it is in code/config **and** its test has passed and evidence is recorded here or in the RTM.
- **Baseline sources:** MACRA advert section 5 (security and privacy by design, Data Protection Act 2024); OWASP ASVS 4.0 / Top 10 (2021) as reference practice. No claim of formal certification is made.

## 1. Scope and security objectives
In scope: the DPCRIS Laravel application, API, field/consumer PWA clients (and any Flutter client), database, queues, notification and licensing connectors, deployment configuration, backups and operational procedures.

Objectives:
1. Protect personal data of senders, receivers and complainants (confidentiality, integrity, availability).
2. Guarantee tenant isolation: no operator can read or modify another operator's data.
3. Guarantee accountability: every login, data change, export and automated decision is attributable and tamper-evident.
4. Prevent unauthorised access, especially to MACRA command-centre functions (MFA + RBAC).
5. Ensure safe offline operation and synchronisation without data loss or injection.
6. Keep AI/automation explainable and subordinate to human officers.

## 2. Compliance obligations mapped

| Obligation (advert / law) | DPCRIS control | Verification |
|---|---|---|
| Data minimisation | Only Minimum Parcel Data Set + operational fields; public views masked; logs redact PII; local device queue stores minimum required | Code review, T-CRYPTO-02, T-CHAT-01 |
| Explicit consent logging for notifications | `consents` rows per parcel/contact/channel with source, timestamp, agent/device evidence; dispatcher refuses without active consent | T-NOTIF-02, T-CONSENT-01 |
| Identity checks before showing personal parcel records | Verification session (contact last-4 + OTP; simulated in demo) issues short-lived tracking token; chatbot returns masked data only until verified | T-CHAT-01, T-VERIFY-01 |
| Automated retention and anonymisation | `privacy:anonymise` scheduled command with configurable periods; audit summary; legal-hold flag | T-RET-01 |
| RBAC on every endpoint | Roles/permissions seeded; policies + middleware; route-by-route RBAC test matrix | T-RBAC-01..03 |
| MFA for MACRA officers | TOTP enforced server-side for all `macra_*` roles; enrolment required; replay protected | T-MFA-01 |
| Encryption in transit and at rest incl. on-device field storage | TLS 1.2+ with HSTS; AES-256-GCM encrypted casts for PII; hashed passwords (Argon2id/bcrypt); encrypted on-device queue (Web Crypto) | T-CRYPTO-01, T-CRYPTO-02, config review |
| Rate limiting | Named limiters on auth, MFA, sync, API, tracking, OTP, chat | T-SEC-05 |
| Immutable, tamper-proof audit log (logins, data changes, AI actions) | Append-only `audit_logs` with SHA-256 hash chain + `audit:verify`; AI actions in `ai_actions`; DB minimal privileges | T-AUDIT-01, T-AUDIT-02 |
| System Security Plan | This document finalised at delivery with as-built details and test evidence | Security acceptance review |

## 3. Roles and security responsibilities
| Role | Security responsibility |
|---|---|
| Security Lead | Owns this plan, threat model, security reviews, vulnerability register, release security sign-off |
| DevSecOps Engineer | Hardening, secrets, TLS, network, backups, monitoring, CI security checks |
| Lead Engineer | Secure design, code review of shared contracts, cryptographic decisions |
| Backend Engineer | Implements controls in Laravel, validation, policies, audit hooks |
| Mobile Engineer | Device storage encryption, token handling, offline queue security |
| Data & Intelligence Engineer | Guardrails, explainability, AI action logging, no-invention rules |
| QA Engineer | Independent security test execution, regression verification |
| All contributors | No secrets in Git, no auth bypass, no disabled security controls |

## 4. Assets and data classification

| Asset | Classification | Notes |
|---|---|---|
| Sender/receiver names, phone, email; complainant contacts | Personal (DPA 2024) | Phone/email encrypted + HMAC hash; masked in UI by role |
| Parcel events, custody history, GPS/checkpoint data | Regulatory/operational; may reveal personal movements | Access-controlled; public view excludes locations beyond district-level status timeline |
| Complaint evidence files | Sensitive personal | Outside web root, random names, SHA-256, signed access, audited downloads |
| Operator licences, tariffs, service standards, compliance alerts, risk assessments | Regulatory | Read: MACRA roles + own operator; write per policy |
| Audit logs, AI action logs | Security-critical | Append-only, hash-chained, read restricted |
| Credentials: passwords, tokens, TOTP secrets, API secrets, APP_KEY | Secrets | Hashed/encrypted; env/secret store; never logged |
| Backups | Confidential | Encrypted at rest; restricted access; restore-tested |

## 5. Architecture and trust boundaries

Trust boundaries: (1) internet -> web/API; (2) API -> database/queue; (3) app -> outbound notification/licensing connectors; (4) agent PWA (untrusted device) -> sync API; (5) MACRA admin network -> command centre; (6) backup/export destinations.

### 5.1 High-level data flow

```mermaid
flowchart LR
    subgraph Device["Field device (untrusted)"]
        A1[Agent PWA] --> A2[(Encrypted local queue: IndexedDB + Web Crypto)]
    end
    subgraph Consumer["Consumer device (untrusted)"]
        C1[Consumer PWA / browser]
    end
    subgraph Edge["Edge"]
        W[HTTPS reverse proxy<br/>TLS 1.2+, HSTS, rate limits]
    end
    subgraph App["DPCRIS application (private network)"]
        API[Laravel API + web<br/>auth, RBAC, policies, validation]
        Q[[Queue worker<br/>notifications, imports, evaluations]]
        S[Scheduler<br/>standards, risk, retention, licensing sync]
        AI[Rules / chatbot engine<br/>explanations + ai_actions log]
    end
    subgraph Data["Data layer (private)"]
        DB[(PostgreSQL + PostGIS<br/>app-level PII encryption)]
        R[(Redis cache/queue)]
        FS[(Evidence storage<br/>outside web root)]
        AUD[(audit_logs hash chain)]
    end
    subgraph External["Simulated / external services"]
        N[Notification drivers:<br/>log-simulated, SMTP, SMS/WhatsApp adapters]
        L[Mock MACRA licensing connector<br/>fixtures]
        M[MACRA officer email + mobile inbox]
    end
    A2 -->|HTTPS bearer sync| W
    C1 -->|HTTPS public/verified| W
    W --> API
    API <--> DB
    API <--> FS
    API --> AUD
    API --> Q
    S --> AI
    S --> DB
    S --> L
    L --> DB
    Q --> N
    Q --> DB
    N --> M
    API --> R
    Q --> R
    EB[Backups: encrypted pg_dump + files] -.-> DB
    EB -.-> FS
```

### 5.2 Personal data flows
| Flow | Data | Protection |
|---|---|---|
| Agent registers parcel offline/online | Sender/receiver name, phone, email, consent | TLS; offline queue encrypted; phone/email encrypted at rest; consent persisted with source |
| Public tracking | Tracking number, status, district-level timeline | Masked fields; rate limited |
| Verified tracking / chatbot | Personal timeline, contacts (masked by default) | Contact match + OTP; short-lived token; attempts limited; logged |
| Notifications to sender/receiver | Name, tracking no, status, link | Consent enforced; recipient encrypted; simulated/log drivers for demo; no PII beyond message need |
| Operator API/CSV import | Parcel and event records | Scoped API client; size/type validation; import errors do not echo full PII; file stored privately or discarded |
| MACRA command centre / exports | All parcel data, complaints, evidence | MFA, role check, cross-tenant reads audited, signed download, CSV injection mitigation |
| Backups | Full DB + evidence | Encrypted, access-restricted, restore tested |
| AI/automation | Events, risk features, chat query | Only authorised DB data; inputs hashed; outputs logged in `ai_actions`; no external model calls for facts |

## 6. Identity, authentication and access control

### 6.1 Roles and seeded permissions
Roles: `macra_admin`, `macra_officer` (regulatory/compliance/investigation), `operator_admin`, `branch_manager`, `agent`, `consumer`. API clients carry scopes (`parcels.write`, `events.write`, `imports.write`, `licences.read`).

| Capability | macra_admin | macra_officer | operator_admin | branch_manager | agent | consumer |
|---|---|---|---|---|---|---|
| View own operator parcels/events | n/a (all) | n/a (all) | own operator | own branch | own branch/own captures | own verified parcel only |
| View all parcels (cross-tenant) | yes (audited) | yes (audited) | no | no | no | no |
| Register parcel / add event | no (read-only default) | no (read-only default) | yes | yes | yes | no |
| Manage branches/agents | no | no | yes | agents in branch (limited) | no | no |
| Manage tariffs/standards | defaults + approve | view all | own operator | no | no | no |
| Manage API clients | view all | view | own operator | no | no | no |
| Trigger licensing sync / view licences | sync + view | view | own licence | no | no | no |
| View alerts/traces | all | all | own operator | own branch | no | no |
| Alert disposition / override | yes | yes (reason required) | no (trace response only) | no | no | no |
| Complaints | all + assign | all + assign/resolve | own operator respond | own branch respond | no | own |
| Reports/export | yes | yes (audited) | own summary | no | no | no |
| AI action log | view | view | no | no | no | no |
| Audit log | view | no (unless auditor role assigned) | no | no | no | no |
| Platform settings/users | yes | no | own users | no | no | no |

RA/CI notes: MACRA officers are read-only on operational parcel data (they oversee, not operate); segregation of duties prevents an operator affecting its own regulatory disposition. The matrix is implemented in `RolePermissionSeeder` + policies + route middleware and verified by the route-by-route RBAC test (T-RBAC-01).

### 6.2 Authentication controls
- Passwords: Argon2id where available (memory 64 MB, time 4, threads 1) else bcrypt cost 12; minimum length 10 with compromised-password check hook (configurable); no password in logs.
- Login throttling: 5 failed attempts per identifier+IP per 5 minutes then exponential lockout; generic error messages; audit `login_failed`.
- Session: server-side, cookie `Secure; HttpOnly; SameSite=Lax`, regenerated on login, invalidated on logout/password change; idle timeout configurable (30 min for MACRA); absolute timeout.
- Tokens (Sanctum): hashed in DB, scoped abilities, expiry (agent mobile 30 days with sliding refresh; MACRA tokens short-lived 8 hours; API client tokens 1 hour), revocable per device. Device binding for agents (`agent_devices`), revoked devices rejected (`device_revoked`).
- MFA for MACRA: TOTP (RFC 6238, SHA-1, 6 digits, 30 s, ±1 window) with encrypted secret and replay guard (`last_used_timestep`); encrypted single-use recovery codes; enrolment enforced on first login; middleware blocks all `macra/*` web and API routes until `mfa_confirmed_at` is set; audit of success/failure.
- Consumer identity verification: separate from login - tracking number + registered contact match + OTP (hashed, 10-minute expiry, max 5 attempts, 60-second resend cooldown); issued tracking token is random 256-bit, stored hashed, bound to session/parcel, 15-minute expiry.

### 6.3 Authorisation controls
- Every route declares auth + permission middleware; every controller action calls a policy or scoped query; tests fail if a protected route is reachable without permission.
- Tenant scoping via `BelongsToOperator` global scope and scoped route binding; cross-tenant access attempts return 404 (no existence leak) and are audit-logged when detectable.
- MACRA cross-tenant queries go through `CrossTenantReadService` which logs `cross_tenant_read` with actor, endpoint, filters, record count.
- Mass assignment: explicit `$fillable`; privileged fields (`operator_id`, `status`, tariff expected values, risk fields, licence snapshot) never mass-assignable from request input.
- No client-side permission checks are trusted; UI hiding is cosmetic only.

## 7. Cryptographic implementation details (planned; as-built to be verified)

| Purpose | Algorithm / standard | Key management |
|---|---|---|
| Transport | TLS 1.2+ (TLS 1.3 preferred), modern cipher suites, HSTS `max-age=31536000; includeSubDomains`, HTTP->HTTPS redirect | Certificates via reverse proxy (Let's Encrypt in deployment; self-signed locally documented) |
| Password storage | Argon2id (fallback bcrypt cost 12) via Laravel `Hash` | No reversible storage |
| PII at rest (phone/email) | Laravel `encrypted` cast: AES-256-GCM (libsodium/OpenSSL via APP_KEY) | `APP_KEY` 32 random bytes, env/secret store only; rotation plan documented |
| Lookup of encrypted values | HMAC-SHA-256 with key derived from APP_KEY (`hash_hmac`) stored in `*_hash` | Same key management as APP_KEY |
| TOTP secrets, recovery codes | Encrypted cast; recovery codes hashed | APP_KEY |
| API client secrets, tokens, OTP codes | Random >= 256-bit values; only SHA-256 hashes stored; constant-time comparison | Secret shown once |
| Audit log integrity | SHA-256 hash chain over canonical JSON + previous hash | Hash key not needed (integrity, not secrecy); chain verified by `audit:verify` |
| Parcel event integrity | SHA-256 chain per parcel over canonical event JSON | As above |
| Evidence integrity | SHA-256 stored per file; manifest in exports | Verified on download/export job |
| On-device offline queue | Web Crypto AES-GCM 256; key derived from agent passphrase (PBKDF2-SHA-256, >= 210k iterations, random salt) held in memory/non-extractable where supported; minimal fields stored | Cleared on logout; device revocation blocks sync |
| Backups | Encrypted archive (host/provider disk encryption + application-level GPG/age encryption of dump) | Separate backup key, documented recovery custodian |
| JWT/sessions | Sanctum opaque tokens (hashed); session IDs random | Revocation on logout/password change |

Notes and honest limitations: (1) PWA key storage in a browser cannot match a hardware keystore; the encrypted queue plus short-lived tokens and device revocation are compensating controls. (2) Hash chains detect tampering but cannot prevent a database administrator from deleting the whole tail; mitigation is DB least privilege, off-host log/backup copies and periodic chain-head anchoring (proposed). (3) TLS termination must be verified in deployment; if Docker is not testable locally this is recorded as a deployment verification gap.

## 8. Application security controls

| Threat (OWASP) | Control | Verification |
|---|---|---|
| Injection (SQL) | Eloquent/query-builder parameter binding; no raw SQL with user input; allow-listed sort/filter columns | T-SEC-01, code review |
| Broken access control / IDOR | Policies, tenant scopes, scoped route binding, permission middleware on every route, 404 for cross-tenant, RBAC matrix test | T-TEN-01..03, T-RBAC-01..03 |
| XSS | Blade auto-escaping; no `{!! !!}` on user data; strict CSP (`default-src 'self'`, nonce/hash for inline where unavoidable); API JSON only; sanitise markdown/none | T-SEC-02, header test |
| CSRF | Laravel CSRF tokens on all state-changing web routes; API uses Bearer tokens (no cookie auth), SameSite cookies | T-SEC-03 |
| Insecure file upload | Allowed MIME whitelist + content-type sniff + extension check, size limit, random storage name, storage outside web root, never executable, served via authorised controller with signed URL, image re-encode where feasible (evidence originals preserved with hash) | T-SEC-04 |
| Rate limiting / brute force | Named rate limiters (see API section 1.4); 429 with `Retry-After`; login lockout | T-SEC-05 |
| Mass assignment / parameter tampering | `$fillable` allow-lists; FormRequest validation; server computes money, risk, status | Code review, tests |
| Security headers | CSP, HSTS, X-Content-Type-Options nosniff, X-Frame-Options DENY, Referrer-Policy strict-origin-when-cross-origin, Permissions-Policy minimal | T-SEC-06 |
| Session/token theft | HttpOnly/Secure/SameSite cookies, short token expiry, revocation, device binding, logout clears local queue | Code review, tests |
| CSV injection | Exports prefix `= + - @` cells; imports treat content as data | T-SEC-04 / test |
| SSRF | No user-supplied URLs fetched server-side | Code review |
| Insecure deserialisation | No PHP `unserialize` of user input; JSON only | Code review |
| Vulnerable components | Lockfiles committed; `composer audit` / `npm audit` in CI; minimal dependencies | CI log |
| Error leakage | `APP_DEBUG=false` in production, generic 500 message, request_id for correlation | Config review |
| Log injection | Structured logging, encoded context, no unescaped newlines from input | Code review |

### 8.1 Offline client security
- Local queue stores only fields needed for sync; PII encrypted (AES-GCM).
- Agent session expires; logout wipes local queue and cached reference data (after confirmed sync or explicit user warning; unsynced events are never silently discarded - the user is warned before logout and the queue remains encrypted until next sync).
- Sync accepts only authenticated, active, non-revoked agents; server validates every event field again (client is untrusted).
- Replay/duplication: `client_event_id` unique per operator + idempotent responses; no event data lost if a batch is resent.
- App updates: cached reference data (tariffs/standards) refreshed on sync/login; version check flags outdated clients.

## 9. Audit trail and monitoring

### 9.1 Audit events (minimum)
- Auth: login success/failure, MFA challenge success/failure, logout, token issuance/revocation, password change, account lockout.
- Access: cross-tenant reads, PII views by non-owner staff, evidence downloads, exports, audit log views.
- Changes: parcel/event ingestion (`source`), tariff and standard changes, licence sync runs, user/role/permission changes, API client creation/revocation, settings changes, complaint status changes.
- Automation: risk assessments, alert creation, auto-trace, escalation, notification sent/simulated/failed, retention run, chatbot query/answer (via `ai_actions`).
- Each entry: occurred_at, actor_type/id/label, action, entity, ip, user_agent, request_id, redacted meta, prev_hash, hash.

### 9.2 Integrity operations
- `php artisan audit:verify` recomputes the chain from genesis and exits non-zero on mismatch; scheduled daily and available on demand; verification result recorded.
- Parcel event chain verified per parcel on export/detail (command `parcels:verify-events {id?}`).
- Application logging: channels (daily files in deployment), failed jobs, queue monitoring; alerts on error spikes, failed-job bursts, audit verification failure, disk/database health. Logs never contain passwords, tokens, full phone/email or evidence contents.
- Incident response: roles, triage, containment (revoke tokens/devices/API keys, rotate secrets), evidence preservation (audit + logs), breach notification assessment under DPA 2024 and MACRA guidance, post-incident review. Documented in the final SSP/handover pack.

## 10. Privacy controls (DPA 2024)
- **Lawful basis/transparency:** privacy notice in English and Chichewa; purpose limitation (regulatory parcel tracking, notifications, complaints); contact for data requests.
- **Consent:** `consents` table as designed; agent captures per-parcel consent during registration with channel toggles; consumer can change/revoke in app; revocation is honoured by dispatcher; consent evidence stored (source, agent/device, IP/UA where available).
- **Minimisation:** no national ID numbers, no ID scans, no marketing use; public tracking masked; only district-level location in public timeline; chat logs redacted; exports limited to needed fields.
- **Accuracy:** consumers can request correction via complaint/app; staff notes append rather than overwrite history.
- **Retention/anonymisation:** configurable periods and `privacy:anonymise` job as in database design section 10; legal-hold flag; audit of each run.
- **Data subject requests:** handled via MACRA contact and operator escalation; system supports search by tracking/phone hash and export/anonymisation per request; response timelines per MACRA policy (to be configured).
- **Processor/transfers:** deployment should keep data in appropriate jurisdiction; notification providers and SMTP are disclosed; demo uses simulated channels.
- **DPIA:** lightweight impact assessment included in final SSP for the chatbot, tracking verification and risk profiling (automated decision-making is advisory only, human review guaranteed).

## 11. AI and chatbot security guardrails
1. Parcel facts come only from database records; no external LLM is queried for factual parcel data in v1.
2. Chatbot refuses personal data until verification; intent router cannot bypass verification.
3. Prompt/input length limits; messages treated as text; no template/code evaluation.
4. Every automated decision has a rule version, inputs hash, output and human-readable reasons; stored in `ai_actions` and linked to alerts.
5. Serious cases always escalate to a human officer with email + officer inbox; nothing is auto-penalised.
6. Officer override records actor, time and reason; alert history is append-only.
7. Risk rules are versioned and configurable only by `macra_admin`; changes audited.

## 12. Infrastructure and DevSecOps controls (DevSecOps Engineer)
- Environment separation (local/dev, staging/demo, production) with separate `.env` and credentials; no production data in dev.
- Secrets: `.env` git-ignored; `.env.example` contains placeholders only; CI secrets in repository secret store; `APP_KEY`, DB, mail, backup keys distinct per environment.
- Network: only 443/80 public; PostgreSQL/Redis on private network, not published in production; firewall default deny; SSH key-only for admin hosts if used.
- Container hardening: pinned base images, non-root app user, read-only filesystem where practical, no dev dependencies in production build, healthchecks.
- TLS termination and security headers at proxy; HTTP -> HTTPS redirect.
- Backups: nightly encrypted `pg_dump` + evidence archive; retain N daily/4 weekly/3 monthly (configurable); **restore drill** executed and documented (T-DR-01); backup access restricted.
- CI/CD: on every change run lint (Pint), tests (PHPUnit), `composer audit`/`npm audit`, secret pattern scan, asset build, container build; deployment only from reviewed main branch with recorded approval. Branch protection and PR review on the MACRA repository.
- Monitoring: uptime/health endpoint, disk, database connections, queue depth/failed jobs, TLS certificate expiry, audit verify job, error log alerting.
- Hardening checklist evidence attached at delivery; untested items explicitly listed (e.g., if Docker could not be run locally).

## 13. Secure development lifecycle
- Threats reviewed at design (this plan) and per feature; security acceptance item in Definition of Done.
- Peer review for every merge; Security Lead review for auth, tenancy, crypto, uploads, exports, AI.
- Automated tests for security controls in CI; regression before release.
- Dependency policy: only maintained packages with compatible licences; lockfiles; review new packages.
- No secrets, real personal data or production credentials in repository, fixtures, screenshots or demo videos. All demo data synthetic and labelled.

## 14. Threat model (STRIDE summary)

| ID | Threat | Scenario | Mitigation | Verify |
|---|---|---|---|---|
| T-01 | Spoofing | Attacker uses stolen agent credentials to inject fake events | Password + token expiry, device binding, rate limits, agent audit, optional device revocation | T-RBAC, T-SEC-05 |
| T-02 | Spoofing | MACRA account takeover | TOTP MFA, login throttling, session hardening, audit alerts | T-MFA-01 |
| T-03 | Spoofing | Consumer guesses tracking numbers and reads personal data | Masked public view, verification OTP, rate limiting, no PII in public endpoints | T-CHAT-01, T-VERIFY-01 |
| T-04 | Tampering | Agent edits event history to hide delay | Append-only events, per-parcel hash chain, server timestamps, audit | T-AUDIT-02, T-LIFE-03 |
| T-05 | Tampering | Insider edits audit log to hide action | Hash chain + daily verify, restricted DB rights, off-host backups | T-AUDIT-01 |
| T-06 | Tampering | Operator changes applied tariff after registration | Parcel stores applied + expected + tariff id snapshot; changes audited | T-TAR-01 |
| T-07 | Repudiation | Agent denies recording a delivery | Event actor, device id, occurred/received timestamps, hash, sync receipt | T-SYNC-04 |
| T-08 | Disclosure | Operator A queries operator B's parcel by ID/tracking no | Tenant scope + policy + 404; isolation tests on web, API, sync, CSV | T-TEN-01..03 |
| T-09 | Disclosure | Consumer accesses another customer's parcel | Verification bound to parcel/contact; tokens short-lived and hashed; 3-5 attempt limits | T-VERIFY-01 |
| T-10 | Disclosure | PII leaks in public timeline, logs, CSV errors, chatbot | Resource masking, log redaction, error row messages omit full PII, chatbot guard | T-CHAT-01, T-SEC-04 |
| T-11 | Disclosure | Evidence file accessible by URL guessing | Random paths outside web root, controller authorisation, signed URLs, audit download | T-SEC-04 |
| T-12 | DoS | Sync/API/OTP/chat flooding | Rate limits per actor/IP, batch size caps, queueing, pagination | T-SEC-05 |
| T-13 | Elevation | Agent calls MACRA/operator-admin endpoints | Route middleware + permission tests per role | T-RBAC-01..03 |
| T-14 | Elevation | Mass assignment sets operator_id/status/risk fields | `$fillable`, FormRequests, server-side computation | Code review/test |
| T-15 | Repudiation | Automated alert/decision unexplained | Rule version + reasons + inputs hash in `ai_actions`; human override logged | T-ALERT-03, T-ALERT-04 |
| T-16 | Tampering | Chatbot prompt tricks it into revealing data | No external LLM facts, verification gate, templates only, logs | T-CHAT-01 |
| T-17 | Supply chain | Malicious/vulnerable dependency | Lockfiles, audits, minimal packages, review | CI |
| T-18 | Privacy | Data kept forever / used beyond purpose | Retention job, minimisation checklist, consent enforcement | T-RET-01, T-NOTIF-02 |

## 15. Security testing plan (summary; detailed in `09_TEST_STRATEGY.md`)
- Automated: RBAC matrix per route, tenant isolation (web, API, sync, CSV, exports), auth/MFA flows, validation, rate limits, upload validation, audit chain tamper detection, event hash tamper detection, IDOR, XSS escaping, CSRF, headers, session cookie flags.
- Manual/DAST-lite: OWASP ZAP baseline scan against the running demo if tooling available; secret scan of git history; dependency audit; backup restore test.
- Secure code review checklist for auth, tenancy, crypto, file handling, exports, AI.
- Findings are recorded in the vulnerability register, triaged by severity, remediated and re-tested; high/critical findings block release.

## 16. Vulnerability register (to be populated; seed entries)

| ID | Source | Finding | Severity | Status | Owner | Evidence / fix |
|---|---|---|---|---|---|---|
| V-001 | Design review | PWA local storage cannot provide hardware-backed key storage equivalent to native secure storage | Medium (accepted risk with compensating controls) | Open - accepted pending D2 | Mobile Engineer / Security Lead | Encrypted queue (AES-GCM, passphrase-derived key), device binding/revocation; document in SSP |
| V-002 | Design review | Hash-chain audit cannot prevent a DB superuser deleting the chain tail; no external anchoring in v1 | Medium | Open - mitigation planned | Security Lead / DevSecOps Engineer | Restricted DB rights, off-host backups, daily `audit:verify`; external anchoring proposed post-challenge |
| V-003 | Environment | Lightweight local route (SQLite, no Docker) means HTTPS/PostgreSQL hardening cannot be fully tested on the workstation; PostgreSQL parity relies on CI | Medium | Open - accepted with disclosure | DevSecOps Engineer | Verify TLS headers in the web server config and PostgreSQL/PostGIS migrations in the CI job or deployment target; record untested items honestly in the final SSP and QA report |
| V-004 | Design review | SQLite dev/test fallback differs from PostgreSQL for JSON/constraints/locking | Low-Medium | Open - mitigate with PostgreSQL CI job | Lead Engineer / DevSecOps Engineer | Keep SQL portable; run PostgreSQL job before release |
| - | - | Remaining rows added during security testing | - | - | - | - |

## 17. Security acceptance checklist (final SSP sign-off)
- [ ] RBAC matrix test passes for every route; no unprotected endpoint
- [ ] Tenant isolation tests pass for web, API, sync, CSV import and exports
- [ ] MFA enforced for MACRA roles; bypass attempts fail
- [ ] Password hashing parameters verified; no plaintext secrets in repo/logs/DB
- [ ] PII encrypted at rest; ciphertext verified in DB; encryption at rest on device verified
- [ ] TLS/HSTS/security headers verified in deployment configuration
- [ ] Rate limits verified (429 + Retry-After)
- [ ] File upload restrictions verified (type, size, path, access control)
- [ ] Audit chain verifies; tamper test detected by `audit:verify`; parcel event tamper detected
- [ ] Consent enforced on notifications; revocation takes effect
- [ ] Verification required before personal parcel details (API + chatbot)
- [ ] Retention/anonymisation job tested on seeded aged data
- [ ] Backups created, restore drill passed and documented (or gap clearly recorded)
- [ ] AI actions logged with reasons; officer override audited
- [ ] Dependency audit reviewed; no high/critical unresolved findings
- [ ] Vulnerability register reviewed; high/critical items closed or explicitly accepted with rationale
- [ ] As-built SSP, DFD, threat model, crypto details and test report attached to handover pack
