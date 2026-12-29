# Database Design - DPCRIS

- **Version:** 0.1 planning baseline (29 December 2026)
- **Target engine:** PostgreSQL 16 with PostGIS (deployment); SQLite for the automated test suite and local fallback (decision D3). All changes via Laravel migrations only.
- **Conventions:** `id` = bigint identity unless noted; `public_id` = ULID/UUID for external references where exposed; `created_at`/`updated_at` timestamptz; money `numeric(12,2)` MWK; timestamps stored UTC, rendered Africa/Blantyre (CAT); soft deletes are **not** used for legal/regulatory records (append-only or explicit status instead); PII columns ending `_enc` hold application-encrypted ciphertext, with a companion `_hash` (HMAC-SHA-256) for exact-match lookup; all tenant tables carry `operator_id` and a composite index leading with it.

## 1. Entity relationship overview (principal relationships)

```mermaid
erDiagram
    OPERATORS ||--o{ OPERATOR_LICENCES : holds
    OPERATORS ||--o{ BRANCHES : has
    OPERATORS ||--o{ USERS : employs
    OPERATORS ||--o{ ROUTES : defines
    OPERATORS ||--o{ TARIFFS : publishes
    OPERATORS ||--o{ SERVICE_STANDARDS : configures
    OPERATORS ||--o{ PARCELS : operates
    OPERATORS ||--o{ COMPLIANCE_ALERTS : receives
    OPERATORS ||--o{ API_CLIENTS : integrates
    BRANCHES ||--o{ USERS : based_at
    USERS ||--o| AGENTS : "agent profile"
    AGENTS ||--o{ AGENT_DEVICES : registers
    DISTRICTS ||--o{ BRANCHES : location
    DISTRICTS ||--o{ PARCELS : destination
    ROUTES ||--o{ PARCELS : used_by
    WEIGHT_BANDS ||--o{ TARIFFS : priced_by
    WEIGHT_BANDS ||--o{ PARCELS : classifies
    TARIFFS ||--o{ PARCELS : applied_to
    SERVICE_STANDARDS ||--o{ PARCELS : governs
    PARCELS ||--o{ PARCEL_EVENTS : history
    PARCELS ||--o| PARCEL_LICENCE_SNAPSHOTS : captures
    PARCELS ||--o| REVENUE_RECORDS : billed
    PARCELS ||--o{ RISK_ASSESSMENTS : scored
    PARCELS ||--o{ COMPLIANCE_ALERTS : triggers
    PARCELS ||--o{ PARCEL_TRACES : traced
    PARCELS ||--o{ COMPLAINTS : complained_about
    PARCELS ||--o{ CONSENTS : consent_for
    PARCELS ||--o{ NOTIFICATIONS : notifies
    COMPLIANCE_ALERTS ||--o{ ALERT_ACTIONS : disposition
    COMPLAINTS ||--o{ COMPLAINT_EVENTS : log
    COMPLAINTS ||--o{ EVIDENCE_FILES : evidence
    CUSTOMERS ||--o{ CONSENTS : gives
    CUSTOMERS ||--o{ COMPLAINTS : lodges
    ROLE_PERMISSION }o--|| ROLES : grants
    ROLE_PERMISSION }o--|| PERMISSIONS : includes
    ROLE_USER }o--|| ROLES : assigns
    USERS ||--o{ ROLE_USER : holds
    API_CLIENTS ||--o{ IMPORT_RUNS : imports
    AGENTS ||--o{ SYNC_BATCHES : syncs
    USERS ||--o{ AUDIT_LOGS : acts
    USERS ||--o{ AI_ACTIONS : decides
```

## 2. Reference and tenancy tables

### 2.1 `districts`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | varchar(80) unique | Seed the 28 districts of Malawi (spellings to be confirmed) |
| region | varchar(20) | Northern / Central / Southern |
| centroid | geography(Point,4326) nullable | PostGIS; optional |
| timestamps | | |

### 2.2 `operators`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| name | varchar(150) | |
| short_code | varchar(20) unique | Used in tracking number prefix if configured |
| operator_type | varchar(20) | courier / postal / both |
| status | varchar(20) | active / suspended / inactive (commercial status, not licence status) |
| contact_email | varchar(150) nullable | |
| contact_phone | varchar(40) nullable | |
| created_at, updated_at | | |

### 2.3 `operator_licences` (current authoritative records; no duplicates)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| operator_id | FK operators | |
| licence_no | varchar(80) | |
| category | varchar(80) nullable | Configurable; pending MACRA categories |
| status | varchar(20) | valid / expired / suspended / revoked |
| issued_at, expires_at | date nullable | |
| source | varchar(30) | mock_macra / manual |
| external_ref | varchar(120) | Unique with source: `unique(source, external_ref)` - **upsert prevents duplicate records** |
| raw_payload | jsonb nullable | Payload from connector |
| payload_hash | char(64) | SHA-256 of payload |
| last_synced_at | timestamptz | |
| timestamps | | |

### 2.4 `branches`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| operator_id | FK operators | |
| district_id | FK districts | |
| name, code | varchar | `unique(operator_id, code)` |
| address | varchar(255) nullable | |
| timestamps | | |

### 2.5 `users`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| operator_id | FK operators nullable | Null for MACRA accounts |
| branch_id | FK branches nullable | |
| name, email (unique), phone | | |
| password | varchar(255) | Hashed (argon2id/bcrypt per config) |
| status | varchar(20) | active / disabled |
| mfa_enabled | boolean default false | Required true for MACRA roles (policy-enforced) |
| mfa_secret | text nullable | Encrypted cast (TOTP secret) |
| mfa_confirmed_at, last_login_at | timestamptz nullable | |
| must_change_password | boolean default false | |
| timestamps | | |

### 2.6 `roles`, `permissions`, `role_user`, `role_permission`
- `roles(id, name unique, label, scope)` - seed: `macra_admin`, `macra_officer`, `macra_compliance`, `operator_admin`, `branch_manager`, `agent`, `consumer`.
- `permissions(id, name unique, description)` - e.g. `parcels.view_own`, `parcels.view_all`, `parcels.create`, `events.create`, `licences.view`, `licences.sync`, `tariffs.manage`, `standards.manage`, `alerts.view`, `alerts.disposition`, `complaints.view_own`, `complaints.investigate`, `reports.view`, `exports.create`, `audit.view`, `users.manage`, `ai.override`, `cross_tenant.read`.
- `role_user(user_id, role_id)` unique pair; `role_permission(role_id, permission_id)` unique pair.
- **Why not a single enum:** roles combine multiple permissions and MACRA vs operator scopes; normalised tables keep policies declarative and testable.

### 2.7 `agents` and `agent_devices`
- `agents(id, user_id unique FK users, operator_id FK, branch_id FK nullable, employee_no, status active/suspended, timestamps)`; `unique(operator_id, employee_no)`.
- `agent_devices(id, agent_id FK, device_uuid varchar(120), platform varchar(30), label nullable, last_seen_at, revoked_at nullable, timestamps)`; `unique(agent_id, device_uuid)`; device binding checked on sync (revoked/unseen devices rejected or flagged per config).

### 2.8 `customers`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| user_id | FK users nullable unique | If the consumer has a login |
| name | varchar(150) | |
| phone_enc, phone_hash | text / char(64) | Encrypted + HMAC lookup |
| email_enc, email_hash | text / char(64) nullable | |
| phone_verified_at, email_verified_at | timestamptz nullable | |
| timestamps | | |

## 3. Operations and pricing tables

### 3.1 `routes`
`id, operator_id, name, origin_district_id FK, destination_district_id FK, service_type varchar(30), active boolean default true, timestamps`; `unique(operator_id, origin_district_id, destination_district_id, service_type)`.

### 3.2 `weight_bands`
`id, operator_id nullable (null = platform default), label varchar(40), min_kg numeric(8,3), max_kg numeric(8,3) nullable, sort smallint, timestamps`; check `max_kg IS NULL OR max_kg >= min_kg`. Default bands are **configurable seed data**, not statutory values.

### 3.3 `tariffs` (effective-dated, versioned)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| operator_id | FK operators | |
| route_id | FK routes nullable | Null = operator-wide fallback for that service type |
| service_type | varchar(30) | |
| weight_band_id | FK weight_bands | |
| amount_mwk | numeric(12,2) | |
| currency | char(3) default 'MWK' | |
| effective_from | date | Inclusive |
| effective_to | date nullable | Exclusive; null = open-ended |
| approval_ref | varchar(80) nullable | MACRA approval reference if available |
| approved_at | timestamptz nullable | |
| status | varchar(20) | draft / active / retired |
| created_by | FK users nullable | |
| timestamps | | |

`unique(operator_id, route_id, service_type, weight_band_id, effective_from)`; index `(operator_id, service_type, weight_band_id, effective_from, effective_to)`.
**Rule:** exactly one applicable tariff per lookup (operator + route-or-fallback + service type + weight band + effective date). Ambiguity returns a configuration error (not a silent pick) and is flagged in tests.

### 3.4 `service_standards` (code-free configuration)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| operator_id | FK operators nullable | Null = platform default |
| route_id | FK routes nullable | Null = all routes |
| service_type | varchar(30) nullable | Null = all services |
| commitment_hours | integer | Must be > 0 |
| basis | varchar(20) | registered_at / dispatched_at |
| at_risk_ratio | numeric(4,3) | e.g. 0.750 = at-risk from 75% of commitment elapsed (**CONFIGURABLE**) |
| stale_after_hours | integer nullable | No-movement threshold |
| auto_trace_after_hours | integer nullable | Delayed beyond this opens an auto-trace |
| escalate_after_hours | integer nullable | Severe delay escalation threshold |
| severe_ratio | numeric(4,3) nullable | e.g. delayed beyond 150% of commitment (**CONFIGURABLE**) |
| effective_from, effective_to | date/timestamptz | Effective-dated versions |
| active | boolean default true | |
| created_by | FK users nullable | |
| timestamps | | |

Resolution order: operator+route+service > operator+route > operator+service > operator default > platform default > none (parcel falls back to `unassessed` until a standard exists).

## 4. Parcel core tables

### 4.1 `parcels` (current projection; rebuildable)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| public_id | char(26) unique | ULID exposed in URLs |
| tracking_no | varchar(30) unique | Server-generated, e.g. `DP-2027-000123` (format configurable) |
| client_parcel_uuid | uuid nullable unique | Idempotency for offline registrations |
| operator_id | FK operators | Tenant key |
| branch_id | FK branches nullable | |
| registered_by_agent_id | FK agents nullable | |
| created_by_user_id | FK users nullable | |
| sender_name, receiver_name | varchar(150) | |
| sender_phone_enc, sender_phone_hash; receiver_phone_enc, receiver_phone_hash | text / char(64) | Encrypted; hash for lookup |
| sender_email_enc, receiver_email_enc (+ hashes) | nullable | |
| origin_district_id, destination_district_id | FK districts | |
| route_id | FK routes nullable | |
| service_type | varchar(30) | |
| weight_kg | numeric(8,3) | > 0 |
| weight_band_id | FK weight_bands nullable | |
| declared_value_mwk | numeric(12,2) nullable | |
| applied_tariff_mwk | numeric(12,2) | Amount charged per source record |
| expected_tariff_mwk | numeric(12,2) nullable | Resolved from `tariffs` at registration |
| tariff_id | FK tariffs nullable | Tariff row used for expectation |
| tariff_mismatch | boolean default false | Set when applied != expected |
| licence_snapshot_id | FK parcel_licence_snapshots nullable | |
| service_standard_id | FK service_standards nullable | Standard used for commitment |
| commitment_basis_at | timestamptz nullable | Registration or dispatch time per standard basis |
| commitment_due_at | timestamptz nullable | |
| status | varchar(20) | registered / dispatched / in_transit / arrived / collected / exception / cancelled / returned |
| status_updated_at | timestamptz | |
| delivered_at | timestamptz nullable | Set on collected (or configurable terminal event) |
| last_event_id | bigint nullable | |
| service_state | varchar(20) nullable | on_time / at_risk / delayed / unassessed |
| risk_score | smallint nullable | 0-100 |
| risk_band | varchar(20) nullable | low / medium / high / critical |
| source | varchar(20) | mobile_offline / mobile_online / api / csv / dashboard |
| registered_at | timestamptz | Real-world registration time (from event) |
| created_at, updated_at | timestamptz | |

Indexes: `(operator_id, status)`, `(operator_id, created_at)`, `(operator_id, destination_district_id)`, `(operator_id, service_state)`, `(operator_id, risk_band)`, `(commitment_due_at)`, `(tracking_no)` unique, `(client_parcel_uuid)` unique.
Checks: `weight_kg > 0`, `applied_tariff_mwk >= 0`, `risk_score BETWEEN 0 AND 100`.

### 4.2 `parcel_events` (append-only; the source of truth for status)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| parcel_id | FK parcels | |
| operator_id | FK operators | Denormalised tenant key for isolation and indexing |
| client_event_id | uuid | Generated by device/API client; `unique(operator_id, client_event_id)` = duplicate protection |
| type | varchar(20) | registered / dispatched / in_transit / arrived / collected / exception / cancelled / returned |
| occurred_at | timestamptz | Source timestamp, preserved exactly |
| received_at | timestamptz | Server time |
| source | varchar(20) | mobile_offline / mobile_online / api / csv / dashboard |
| actor_type | varchar(20) | agent / operator_user / macra_user / api_client / system |
| agent_id, user_id, branch_id, district_id | nullable FKs | Who/where |
| latitude, longitude | numeric(10,7) / numeric(10,7) nullable | Optional; PostGIS point derived if enabled |
| notes | varchar(500) nullable | Field notes |
| payload | jsonb nullable | Original event payload (redacted of secrets) |
| sequence | integer | Server-assigned per parcel inside transaction; `unique(parcel_id, sequence)` |
| prev_hash | char(64) nullable | Previous event hash for this parcel (genesis constant for first) |
| hash | char(64) | `SHA-256(prev_hash || canonical_json(event))` |
| created_at | timestamptz | |

Indexes: `(parcel_id, occurred_at)`, `(parcel_id, sequence)` unique, `(operator_id, type)`, `(operator_id, received_at)`.
**Immutability:** no update/delete in application code; optional DB trigger to block UPDATE/DELETE; retention may null free-text `payload`/`notes` after the retention period while preserving `type`, timestamps, hashes and IDs.

### 4.3 `parcel_licence_snapshots` (immutable evidence)
`id, parcel_id FK unique, operator_id, operator_licence_id nullable FK, licence_no, category nullable, status, issued_at nullable, expires_at nullable, source, raw_payload_hash, captured_at, created_at`.

### 4.4 `revenue_records`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| parcel_id | FK parcels unique | |
| operator_id | FK operators | |
| tariff_id | FK tariffs nullable | |
| expected_amount_mwk | numeric(12,2) | |
| applied_amount_mwk | numeric(12,2) | |
| collected_amount_mwk | numeric(12,2) default 0 | |
| balance_mwk | numeric(12,2) | `applied - collected` (stored, updated by service) |
| status | varchar(20) | balanced / underpaid / overpaid / unverified |
| currency | char(3) default 'MWK' | |
| recorded_at, updated_at | | |

Index `(operator_id, status)`. Interpretation of "revenue assurance" and "revenue balances" is flagged as **ASSUME** for ToR confirmation.

## 5. Standards, risk and compliance tables

### 5.1 `service_standard_evaluations` (append-only)
`id, parcel_id FK, operator_id FK, service_standard_id FK nullable, state varchar(20), due_at nullable, hours_elapsed numeric(8,2), inputs jsonb, evaluated_at`; index `(parcel_id, evaluated_at)`, `(operator_id, state)`.

### 5.2 `risk_assessments` (append-only, explainable)
`id, parcel_id FK, operator_id FK, score smallint (0-100), band varchar(20), rule_version varchar(20), inputs_hash char(64), reasons jsonb /* [{code,label,contribution,evidence}] */, evaluated_at`; index `(parcel_id, evaluated_at)`, `(operator_id, band)`.

### 5.3 `compliance_alerts`
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| public_id | char(26) unique | |
| operator_id | FK operators | |
| parcel_id | FK parcels nullable | |
| type | varchar(40) | licence_invalid / tariff_mismatch / tariff_unapproved / revenue_exception / delay_risk / delay_delayed / missing_milestone / exception_event |
| severity | varchar(20) | low / medium / high / critical |
| rule_code | varchar(60) | e.g. `delay.severe.v1` |
| title | varchar(200) | |
| explanation | jsonb | `{reasons:[...], evidence:{parcel, events, tariff, licence, standard}, thresholds:{...}, recommended_action}` |
| risk_assessment_id | FK risk_assessments nullable | |
| trace_id | FK parcel_traces nullable | |
| dedupe_key | varchar(160) unique | `rule_code:parcel_id:window` prevents alert storms |
| status | varchar(20) | open / acknowledged / escalated / resolved / overridden / closed |
| first_detected_at, last_detected_at | timestamptz | |
| detected_count | integer default 1 | |
| acknowledged_by, acknowledged_at | FK users / timestamptz nullable | |
| resolved_by, resolved_at, resolution_note | nullable | |
| overridden_by, overridden_at, override_reason | nullable | Mandatory reason for override |
| timestamps | | |

Indexes: `(operator_id, status)`, `(operator_id, severity)`, `(parcel_id)`, `(type)`.

### 5.4 `parcel_traces`
`id, public_id unique, reference unique, parcel_id FK, operator_id FK, alert_id FK compliance_alerts nullable, reason varchar(255), opened_by_type (system/officer), opened_by_user_id nullable, status (open/awaiting_operator/responded/closed), opened_at, due_at nullable, operator_response text nullable, responded_at nullable, closed_at nullable, closed_by_user_id nullable, outcome nullable, timestamps`.

### 5.5 `alert_actions` (append-only disposition log)
`id, alert_id FK, actor_type (system/automation/officer), user_id nullable, action (created/operator_notified/trace_opened/escalated_email/escalated_mobile/acknowledged/escalated/resolved/overridden/note), note text nullable, metadata jsonb nullable, created_at`.

### 5.6 `ai_actions` (append-only; AI/automation transparency)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| action_type | varchar(40) | risk_assessment / alert / trace / escalation / chatbot_query / notification_routing |
| actor | varchar(20) | automation / user / system |
| user_id | FK users nullable | For human queries or decisions |
| entity_type, entity_id | varchar | Parcel, alert, chatbot session, etc. |
| rule_version | varchar(40) nullable | Version of rules/templates used |
| inputs_hash | char(64) | Hash of inputs used (no raw PII needed) |
| output | jsonb | Structured output (e.g., score/band or alert id) |
| explanation | jsonb nullable | Reasons shown to humans |
| human_decision | varchar(20) default 'pending' | pending / accepted / overridden / rejected / not_required |
| decided_by_user_id, decided_at, decision_note | nullable | |
| created_at | | |

Index `(entity_type, entity_id)`, `(action_type, created_at)`.

## 6. Consumer, complaint and notification tables

### 6.1 `consents`
`id, customer_id FK customers nullable, parcel_id FK parcels nullable, contact_type varchar(10) nullable (sender/receiver), channel varchar(15) (sms/whatsapp/email), purpose varchar(40) default 'parcel_notifications', granted boolean, source varchar(30) (agent_capture/consumer_app/consumer_web), granted_at, revoked_at nullable, evidence jsonb nullable (agent id, device, ip, user agent), created_at`.
Index `(parcel_id, contact_type, channel, purpose)`, `(customer_id, channel, purpose)`. Notification dispatch requires a matching granted, non-revoked consent (latest record wins).

### 6.2 `notifications` (outbox + delivery log)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK | |
| public_id | char(26) unique | |
| operator_id | FK operators nullable | |
| parcel_id | FK parcels nullable | |
| customer_id | FK customers nullable | |
| complaint_id | FK complaints nullable | |
| channel | varchar(15) | sms / whatsapp / email |
| recipient_enc, recipient_hash | | Encrypted address + hash |
| template | varchar(60) | Arrival, collection, complaint update, escalation |
| subject, body | text nullable | Rendered body stored for evidence |
| payload | jsonb nullable | Provider request summary (no secrets) |
| consent_id | FK consents nullable | Consent relied upon |
| status | varchar(20) | queued / sending / sent / failed / simulated / cancelled |
| provider | varchar(30) | log / smtp / sms_adapter / whatsapp_adapter |
| provider_message_id | varchar(120) nullable | |
| attempts | smallint default 0 | |
| last_error | text nullable | |
| queued_at, sent_at | timestamptz nullable | |
| created_at | | |

Indexes `(status, queued_at)`, `(parcel_id, template)`, `(operator_id)`.

### 6.3 `complaints`
`id, reference unique, parcel_id FK nullable, operator_id FK nullable, complainant_customer_id FK nullable, complainant_name, complainant_phone_enc, complainant_phone_hash, complainant_email_enc, category varchar(40) (missing_parcel/delay/damaged/wrong_delivery/tariff_or_fee/operator_conduct/privacy/other), description text, priority varchar(15) default normal, status varchar(20) (submitted/acknowledged/investigating/escalated/resolved/rejected/closed), assigned_to_user_id nullable, resolution_summary text nullable, resolved_at nullable, satisfaction_rating smallint nullable CHECK 1-5, satisfaction_comment text nullable, created_at, updated_at`.
Indexes `(operator_id, status)`, `(parcel_id)`, `(status, created_at)`.

### 6.4 `complaint_events` (append-only)
`id, complaint_id FK, actor_type (complainant/operator/macra/system), user_id nullable, type (status_change/note/evidence_uploaded/assigned/resolution/satisfaction_change), body text nullable, meta jsonb nullable, created_at`.

### 6.5 `evidence_files`
`id, public_id char(26) unique, complaint_id FK nullable, complaint_event_id FK nullable, parcel_id FK nullable, parcel_event_id FK nullable, uploaded_by_type, uploaded_by_id nullable, original_name varchar(255), disk varchar(30), path varchar(500) (random, outside web root), mime varchar(100), size_bytes bigint, sha256 char(64), visibility varchar(20) (macra_only/involved_parties), created_at`.
Access only via signed, authorised controller routes that write an audit entry on every download. Validation: allowed MIME list (jpeg, png, webp, pdf, heic where supported), max size (config, default 5 MB), content-type verification, random filenames, optional encryption at rest.

### 6.6 `chat_sessions` (optional support table for identity-verified chatbot)
`id, public_id unique, channel (web/consumer_app/whatsapp), parcel_id nullable FK, verification_method, verified_at nullable, verification_attempts smallint default 0, locked_until nullable, locale (en/ny), created_at, last_active_at`. Chat turns are logged in `ai_actions` (redacted, no secrets).

## 7. Integration, sync and platform tables

### 7.1 `api_clients`
`id, operator_id FK nullable, name, key_id varchar(40) unique (public identifier), secret_hash char(64), scopes jsonb, status (active/revoked), rate_limit_per_minute integer default 60, allowed_ips jsonb nullable, expires_at nullable, last_used_at nullable, created_by nullable FK users, timestamps`. Secret displayed once at creation.

### 7.2 `import_runs`
`id, operator_id FK, api_client_id FK nullable, uploaded_by_user_id FK nullable, type (csv/api_batch), original_filename varchar(255) nullable, file_hash char(64) nullable, mapping jsonb nullable (source column -> DPCRIS field mapping used for this run), mapping_profile varchar(60) nullable, status (pending/processing/completed/completed_with_errors/failed), total_rows, accepted_rows, rejected_rows, duplicate_rows, errors jsonb nullable (row number, field, reason - capped), started_at nullable, finished_at nullable, timestamps`.

### 7.3 `sync_batches`
`id, batch_id uuid unique (client), agent_id FK, operator_id FK, device_uuid varchar(120), events_received, accepted, duplicates, rejected, received_at, response_summary jsonb nullable, ip varchar(45) nullable`; index `(agent_id, received_at)`.

### 7.4 `idempotency_keys`
`id, scope varchar(60), key varchar(120), request_hash char(64), response_code smallint, response_body jsonb, created_at, expires_at`; `unique(scope, key)` for operator API write endpoints.

### 7.5 `settings`
`id, group varchar(40), key varchar(80) unique, value jsonb, updated_by nullable, timestamps`. Holds configurable values: tracking number format, risk rule weights and thresholds, retention periods, auto-trace and escalation thresholds where not route-specific, notification limits, officer escalation email list. All changes audited.

### 7.6 Laravel standard tables
`migrations`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`. Queue/cache driver `database` locally; Redis in deployment.

## 8. Audit log

### 8.1 `audit_logs` (append-only, global hash chain)
| Column | Type | Notes |
|---|---|---|
| id | bigint PK (auto-increment defines chain order) | |
| occurred_at | timestamptz | |
| actor_type | varchar(20) | user / api_client / agent / system |
| actor_id | bigint nullable | |
| actor_label | varchar(160) nullable | Email/name snapshot for readability |
| action | varchar(80) | login, login_failed, logout, mfa_failed, created, updated, viewed_pii, cross_tenant_read, exported, downloaded_evidence, ai_action, ai_override, sync_batch, csv_import, licence_sync, retention_run, ... |
| entity_type | varchar(80) nullable | |
| entity_id | varchar(80) nullable | |
| ip | varchar(45) nullable | |
| user_agent | varchar(255) nullable | |
| request_id | varchar(40) nullable | Correlates with application logs |
| meta | jsonb nullable | Redacted before/after summary, never raw secrets or full PII |
| prev_hash | char(64) nullable | Hash of previous `audit_logs` row |
| hash | char(64) | `SHA-256(prev_hash || canonical_json(row fields))` |
| created_at | timestamptz | |

Indexes `(occurred_at)`, `(actor_type, actor_id)`, `(entity_type, entity_id)`, `(action)`.
Integrity: `audit:verify` command recomputes the entire chain and reports the first inconsistent row; optional database trigger blocks UPDATE/DELETE; audit entries are written synchronously within the same transaction as the state change where possible, otherwise via a fail-closed listener. Deletion is never provided in the UI.

## 9. Data classification and encryption

| Class | Examples | Storage rule |
|---|---|---|
| Public | Tracking number, generic status | Plain |
| Regulatory / internal | Operator licence snapshots, tariffs, alerts, risk assessments | Plain in DB, access-controlled |
| Personal | Sender/receiver names, phone, email, complainant contacts | Names plain (minimised display); phone/email encrypted (`_enc`) + HMAC lookup (`_hash`); masked in UI/logs/exports unless role permits |
| Evidence | Complaint photos, PDFs, identity-related uploads | Object storage path outside web root, random names, SHA-256, signed access, optional encryption at rest |
| Secrets | Passwords, API secrets, TOTP secrets, app keys | Hashed or encrypted; never logged; env-managed app key |
| Audit / AI | Audit chain, AI action log | Append-only, hash-chained, access restricted to MACRA admin/auditor roles |

## 10. Retention and anonymisation (configurable defaults, pending MACRA confirmation)

| Data | Default retention | Action on expiry |
|---|---|---|
| Parcel personal contact fields | 24 months after `delivered_at` or last update | Replace names with `[anonymised]`; null encrypted contacts and hashes; keep non-PII analytics fields |
| Parcel events free-text payload/notes | 24 months | Null free text; keep type, timestamps, actor, sequence, hashes |
| Evidence files | 24 months after complaint closure (or longer if investigation/legal hold) | Purge blob; keep metadata and hash |
| Notifications (body/recipient) | 12 months | Purge body and recipient ciphertext; keep status counts |
| Chat sessions/turns | 12 months | Purge |
| Audit logs | 84 months (configurable) | Retain; PII minimised at creation |
| Risk assessments / evaluations | 24 months | Retain aggregates; purge reasons containing PII (none expected) |

`privacy:anonymise` scheduled command implements this and writes an audit entry + summary counts. Legal-hold flag on complaints/parcels suspends anonymisation (proposed).

## 11. Migration and change policy
- Every schema change is a version-controlled Laravel migration; no manual production DDL.
- Migrations must be reversible where safe; destructive migrations require Architect + Security approval and a backup note.
- Seeders are idempotent; demo/mock datasets are clearly named (`MockDataSeeder`, `ReferenceDataSeeder`) and never run silently in production.
- Naming: snake_case plural tables, singular Eloquent models, FKs `<table>_id`, unique constraints and checks named explicitly.
- PostgreSQL-specific features (jsonb operators, partial indexes) are used behind query scopes; a PostgreSQL CI job is required before release; PostGIS columns are nullable so the core works without PostGIS.
- A generated schema reference (e.g., `schema:dump` or `doctrine`/migration review) will be attached to the API/handover documentation at release.

## 12. Open data questions for the ToR
1. Prescribed field names/codes for the uniform DPCRIS schema (TOR-PENDING-08).
2. Actual licence categories, fees, renewal rules and tariff approval semantics (TOR-PENDING-09).
3. Required retention periods under MACRA policy/DPA 2024 implementation guidance.
4. Whether revenue assurance means declared parcel value, tariff revenue, or licence fee remittance (ASSUME: tariff revenue verification per parcel; confirm).
