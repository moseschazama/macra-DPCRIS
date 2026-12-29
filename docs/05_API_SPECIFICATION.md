# API Specification - DPCRIS

- **Version:** 0.1 planning baseline (29 December 2026)
- **Contract status:** This document specifies the planned REST API. The machine-readable OpenAPI 3.1 contract (`docs/openapi.yaml`) and interactive documentation route will be produced in Sprint 1 and kept in step with the implementation. Endpoint names may change if the ToR prescribes specific APIs (TOR-PENDING-02).
- **Base path:** `/api/v1` (web dashboards use server-rendered routes, not this API).
- **Format:** JSON (`Content-Type: application/json`), timestamps ISO 8601 UTC (`2027-01-05T14:30:00Z`), dates `YYYY-MM-DD`, currency `MWK` with decimal amounts (strings or numbers with 2 decimals; clients must not use floats for arithmetic).

## 1. Conventions

### 1.1 Authentication summary
| Consumer | Mechanism | Notes |
|---|---|---|
| Field agent (PWA/Flutter) | `POST /auth/login` -> Bearer token (Sanctum) + registered device UUID | Token abilities limited to agent endpoints; device checked on sync |
| Consumer (PWA/Flutter) | Optional account login (Bearer token) or per-parcel verification token for tracking/consent | Public tracking is masked; personal detail requires verification |
| Operator integration | API client (`key_id` + `secret`) exchanged at `POST /auth/token` for a short-lived Bearer token with scopes | Secret shown once, stored hashed; scopes + rate limit per client |
| MACRA officer (API/mobile inbox) | Login + TOTP MFA challenge -> Bearer token | MFA mandatory; token abilities include `macra` |
| MACRA officer (web) | Session cookie + CSRF + TOTP MFA | Livewire dashboard |

All endpoints except `/auth/login`, `/auth/token`, `/auth/mfa/verify`, public tracking and tracking-verification endpoints require `Authorization: Bearer <token>`. Token abilities and policies are enforced server-side on every endpoint (AD-SEC-03); frontend checks are never trusted.

### 1.2 Standard response envelope
Success:
```json
{
  "data": { },
  "meta": { "request_id": "01J..." }
}
```
Collections add pagination:
```json
{
  "data": [ ],
  "meta": { "page": 1, "per_page": 20, "total": 134, "last_page": 7 },
  "links": { "next": "/api/v1/macra/alerts?page=2" }
}
```
Errors:
```json
{
  "message": "The given data was invalid.",
  "code": "validation_error",
  "errors": { "weight_kg": ["Weight must be greater than zero."] },
  "request_id": "01J..."
}
```
| HTTP | `code` examples | Meaning |
|---|---|---|
| 400 | `bad_request` | Malformed JSON / query |
| 401 | `unauthenticated`, `invalid_credentials`, `mfa_required` | Not authenticated |
| 403 | `forbidden`, `mfa_required`, `device_revoked` | Authenticated but not allowed |
| 404 | `not_found` | Also returned for cross-tenant resources to avoid existence leaks |
| 409 | `conflict`, `duplicate_resource` | State conflict |
| 422 | `validation_error` | Field validation |
| 429 | `rate_limited` | With `Retry-After` |
| 500 | `server_error` | Generic message; details only in logs |

### 1.3 Idempotency and duplicate protection
- All `POST` write endpoints accept `Idempotency-Key` (UUID) header; the response is stored against `(scope, key)` for 24h and replayed for identical requests; a different body under the same key returns 409.
- Parcel events always carry a `client_event_id` (UUID). `unique(operator_id, client_event_id)` is the final duplicate guard for agents, APIs and CSV. A duplicate returns the original reference with status `duplicate`, never an error that would cause a client to retry blindly.
- Offline parcel registrations carry `client_parcel_uuid`; repeating a registration with the same UUID returns the existing parcel.

### 1.4 Rate limits (initial defaults; configurable)
| Scope | Limit |
|---|---|
| `POST /auth/login`, MFA verify | 10/min/IP, 5/min/IP for MFA (lockout after repeated failures) |
| Agent sync | 120/min/agent |
| Operator API | 60/min/client default (per-client setting) |
| Public tracking / verification / chat | 30/min/IP; OTP send 5/hour/parcel |
| MACRA API | 120/min/user |

Responses include `X-RateLimit-Limit`, `X-RateLimit-Remaining`, `Retry-After` (on 429).

### 1.5 Pagination, filtering, sorting
- `page` and `per_page` (default 20, max 100). Large event/audit feeds may use cursor pagination later (`cursor`).
- Filters as query params (e.g. `status=open`, `severity=high,critical`, `operator_id=`, `from=`, `to=`, `district_id=`).
- `sort=-created_at` (descending) or `sort=created_at`. Allowed sort fields are documented per endpoint and validated.

## 2. Authentication endpoints

| Method | Path | Auth | Purpose |
|---|---|---|---|
| POST | `/api/v1/auth/login` | Public | Staff/agent/consumer login. Body: `identifier` (email or phone), `password`, optional `device` `{uuid, platform, label}` for agents. Returns `{token, actor}` or `{mfa_required: true, challenge_token, method: "totp"}` for MACRA roles |
| POST | `/api/v1/auth/mfa/verify` | Public (challenge token) | `{challenge_token, code}` -> Bearer token (TOTP, 6 digits, 30s step, +/-1 window; replay-protected) |
| POST | `/api/v1/auth/token` | API client | `{key_id, secret}` -> `{token, token_type: "Bearer", expires_in, scopes}` for operator integrations |
| POST | `/api/v1/auth/logout` | Bearer | Revokes current token / session; audit `logout` |
| GET | `/api/v1/auth/me` | Bearer | Current actor: id, type, name, roles, permissions, operator/branch, MFA state |
| POST | `/api/v1/auth/password/change` | Bearer | `{current_password, password, password_confirmation}` |

Every login success and failure writes an audit entry (`login`, `login_failed`, `mfa_failed`, `logout`).

## 3. Field-agent capture API (Layer 1 -> Engine)

Token type: agent. All data scoped to the agent's operator and branch permissions.

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/v1/agent/context` | Agent, operator, branch, active reference data: districts, routes, service types, weight bands, effective tariffs, sync settings, latest app version, in-app help prompts |
| POST | `/api/v1/parcels` | Online parcel registration (same body as a `registered` sync item). Returns parcel with server-issued `tracking_no`, `qr_payload`, `label` data |
| GET | `/api/v1/parcels/{identifier}` | Lookup by tracking number or client UUID (operator-scoped) with latest events |
| POST | `/api/v1/parcels/{identifier}/events` | Append one lifecycle event (online). `client_event_id` required |
| POST | `/api/v1/sync/events` | Batch sync of offline registrations and events (primary offline path) |
| GET | `/api/v1/parcels/{identifier}/label` | Printable label payload/PDF (QR + Code128 barcode, tracking number or client UUID, route, weight band) |
| GET | `/api/v1/sync/batches` | Agent's recent sync receipts |

### 3.1 Offline batch sync: `POST /api/v1/sync/events`
Headers: `Authorization`, `X-Device-Id`.
```json
{
  "batch_id": "8b1c0f8e-2b7a-4d4a-9d3b-0f6a7e2c9a11",
  "device_id": "agent-android-7f3c",
  "app_version": "1.0.0",
  "events": [
    {
      "client_event_id": "d4b0d0e6-5a3f-4d0f-a6c8-3d1a9b6f2e01",
      "type": "registered",
      "occurred_at": "2027-01-04T08:12:00Z",
      "parcel": {
        "client_parcel_uuid": "c7a8b6e2-1c5d-4e9f-9b0a-2f4d6c8e0a11",
        "sender": {"name": "Thandiwe Banda", "phone": "+265991234567", "consent": {"sms": true, "whatsapp": false, "email": false}},
        "receiver": {"name": "Yamikani Phiri", "phone": "+265881112223", "consent": {"sms": true, "whatsapp": false, "email": false}},
        "origin_district": "Blantyre",
        "destination_district": "Lilongwe",
        "route_id": 12,
        "service_type": "standard",
        "weight_kg": 2.4,
        "weight_band_id": 3,
        "applied_tariff_mwk": "4500.00",
        "registered_at": "2027-01-04T08:10:00Z"
      },
      "data": {"branch_id": 4, "notes": "Picked up at shop"},
      "device_recorded_at": "2027-01-04T08:12:03Z"
    },
    {
      "client_event_id": "e5c1e1f7-6b40-4e1a-b7d9-4e2b0c7a3f02",
      "type": "dispatched",
      "parcel_ref": {"client_parcel_uuid": "c7a8b6e2-1c5d-4e9f-9b0a-2f4d6c8e0a11"},
      "occurred_at": "2027-01-04T09:30:00Z",
      "data": {"branch_id": 4, "notes": "Loaded on Lilongwe vehicle"},
      "device_recorded_at": "2027-01-04T09:30:05Z"
    }
  ]
}
```
Response `200` (per-item outcomes; the batch itself is accepted even if individual items are rejected):
```json
{
  "data": {
    "batch_id": "8b1c0f8e-2b7a-4d4a-9d3b-0f6a7e2c9a11",
    "received_at": "2027-01-04T10:02:11Z",
    "results": [
      {
        "client_event_id": "d4b0d0e6-5a3f-4d0f-a6c8-3d1a9b6f2e01",
        "status": "accepted",
        "server_event_id": 90112,
        "server_sequence": 1,
        "parcel": {
          "public_id": "01J9Z4K2M8V3Q1W7X5Y6Z8A0B2",
          "tracking_no": "DP-2027-000123",
          "qr_payload": "DPCRIS:DP-2027-000123",
          "client_parcel_uuid": "c7a8b6e2-1c5d-4e9f-9b0a-2f4d6c8e0a11"
        }
      },
      {
        "client_event_id": "e5c1e1f7-6b40-4e1a-b7d9-4e2b0c7a3f02",
        "status": "duplicate",
        "server_event_id": 90112,
        "server_sequence": 2
      }
    ],
    "summary": {"received": 2, "accepted": 1, "duplicates": 1, "rejected": 0}
  }
}
```
Item rejection example: `{"client_event_id":"...","status":"rejected","code":"validation_error","message":"Unknown route_id","retryable":false}`. HTTP-level failures (`5xx`, `429`, network) are retryable for the whole batch; item-level retryable failures are flagged (`retryable: true`, e.g. transient tariff resolution). Sync never silently discards an item: every event is either accepted, duplicate, or explicitly rejected with a reason; the client keeps rejected items for correction.

Server processing per item (inside a DB transaction): validate -> duplicate check -> append `parcel_events` (sequence + hash) -> update parcel projection -> compliance checks (licence snapshot, tariff, revenue) -> schedule risk/standard evaluation -> notification on arrival/collection -> audit. `registered` also allocates the tracking number and evaluates initial alerts.

### 3.2 Lifecycle event types and required fields
| Type | Required `data` | Notes |
|---|---|---|
| registered | full `parcel` object | Sets `registered_at`; captures consent, licence snapshot, tariff expectation |
| dispatched | optional branch/district/notes | Sets `commitment_basis_at` if standard basis is `dispatched_at` |
| in_transit | optional location | May repeat for checkpoints |
| arrived | destination branch/district or location | Triggers arrival notification if consented |
| collected | receiver identity note optional | Sets `delivered_at`; triggers collection notification; evaluates on-time/delayed |
| exception | `reason` required | Flags `exception_event` alert; affects risk |
| cancelled / returned | `reason` required | Terminal states; no delivery notifications |

`occurred_at` must not be in the future by more than a configured clock-skew allowance (default 5 minutes); older timestamps are accepted (offline).

## 4. Operator integration API (Layer 3 - Bridge)

Token type: API client bound to one operator; scopes (`parcels.write`, `events.write`, `imports.write`, `licences.read`).

| Method | Path | Purpose |
|---|---|---|
| POST | `/api/v1/integrations/parcels` | Batch upsert parcels (max 500/request). Items carry `client_parcel_uuid` or `external_ref`; duplicates return existing records; response lists per-item status |
| POST | `/api/v1/integrations/events` | Batch append events (max 500/request); same item semantics as agent sync without device binding |
| POST | `/api/v1/integrations/imports` | Multipart CSV upload: `file`, optional `type` (`parcels` default or `events`), optional `mapping` JSON (source column -> DPCRIS field) or `mapping_profile` name. Returns `202` with `import_run` id (queued job) |
| GET | `/api/v1/integrations/imports/{id}` | Run status, counts, row errors (row number, field, reason) |
| GET | `/api/v1/integrations/imports` | List own import runs |
| GET | `/api/v1/integrations/licences` | Current licence records for the operator (from latest sync) |
| GET | `/api/v1/integrations/parcels/{identifier}` | Read own parcel with events (for reconciliation) |
| GET | `/api/v1/integrations/notifications` | Optional: own parcel notification delivery status summary |

### 4.1 CSV import specification (v1)
Two layouts, selected automatically or by `type`:
- **Parcels CSV** - canonical headers: `client_parcel_uuid, sender_name, sender_phone, sender_sms_consent, sender_whatsapp_consent, sender_email_consent, sender_email, receiver_name, receiver_phone, receiver_sms_consent, receiver_whatsapp_consent, receiver_email_consent, receiver_email, origin_district, destination_district, route_code, service_type, weight_kg, applied_tariff_mwk, registered_at, external_ref`
- **Events CSV** - `client_event_id, tracking_no, client_parcel_uuid, type, occurred_at, district, branch_code, notes, latitude, longitude`

Rules:
- UTF-8, comma-separated, one header row, max 10 MB / 5,000 rows per file (configurable).
- `mapping` maps source headers to DPCRIS fields, e.g. `{"Waybill":"tracking_no","Consignee":"receiver_name","Tel":"receiver_phone"}`; unmapped canonical fields use defaults where documented; required targets missing from both file and mapping reject the file at upload.
- Per-row validation: required fields, date parse (ISO 8601 or `d/m/Y H:i` for registered_at? - only documented ISO 8601 accepted in v1), weight > 0, district exists (case-insensitive match; unknown rejected), route code belongs to the operator, consent flags `Y/N/true/false/1/0`.
- Accepted rows are processed idempotently by `client_parcel_uuid` / `client_event_id`; duplicates counted as `duplicate_rows`.
- Row errors do not abort the file; each is reported in `errors` and the run finishes `completed_with_errors` if any rows were rejected.
- File content is never executed; CSV injection is mitigated in exports (leading `= + - @` prefixed) and imports are treated as data only.

## 5. Consumer API (Layer 4 - Connect)

### 5.1 Public tracking (masked)
`GET /api/v1/track/{tracking_no}` - no auth, rate-limited. Returns:
```json
{
  "data": {
    "tracking_no": "DP-2027-000123",
    "status": "in_transit",
    "service_type": "standard",
    "origin": "Blantyre",
    "destination": "Lilongwe",
    "events": [
      {"type": "registered", "occurred_at": "2027-01-04T08:10:00Z", "location": "Blantyre"},
      {"type": "dispatched", "occurred_at": "2027-01-04T09:30:00Z", "location": "Blantyre"},
      {"type": "in_transit", "occurred_at": "2027-01-04T15:10:00Z", "location": "Lilongwe"}
    ],
    "verification_required_for_details": true
  }
}
```
No names, phone numbers, emails, agent identities, notes, evidence or tariffs are exposed publicly.

### 5.2 Identity verification for personal parcel details
| Method | Path | Purpose |
|---|---|---|
| POST | `/api/v1/tracking/verify/start` | `{tracking_no, phone_last4}` (must match sender or receiver phone on record). Sends a one-time code to the registered phone/email (simulated in demo, logged as simulated). Always returns a generic `202` (`session_id`, `masked_destination`, `expires_at`) - no confirmation of which party matched beyond the masked destination |
| POST | `/api/v1/tracking/verify/confirm` | `{session_id, code}` -> short-lived `tracking_token` (default 15 min, bound to tracking number and session) or generic failure; 5 attempts then session locked |
| GET | `/api/v1/consumer/parcels/{tracking_no}` | Header `X-Tracking-Token` (or consumer Bearer token with ownership). Returns full timeline with sender/receiver-perspective details, consent state, expected delivery window |

### 5.3 Consumer accounts, consents, complaints
| Method | Path | Purpose |
|---|---|---|
| POST | `/api/v1/consumer/register` | `{name, phone, email?, password}` -> account + token (phone verification via OTP flow, simulated in demo) |
| POST | `/api/v1/consumer/login` | Phone/email + password or OTP -> Bearer token |
| GET | `/api/v1/consumer/consents` | Current channel preferences (customer-level and per-parcel) |
| PUT | `/api/v1/consumer/consents` | Update preferences `{channel, purpose, granted}` (or per parcel) with audit and timestamp |
| POST | `/api/v1/consumer/complaints` | JSON or multipart: `{parcel_tracking_no?, category, description, contact?}` -> complaint reference |
| GET | `/api/v1/consumer/complaints` | Own complaints with status |
| GET | `/api/v1/consumer/complaints/{reference}` | Detail + timeline + evidence metadata |
| POST | `/api/v1/consumer/complaints/{reference}/evidence` | Multipart `file` (+ optional `note`). Allowed types/size validated; SHA-256 stored; returns evidence metadata |
| POST | `/api/v1/consumer/complaints/{reference}/feedback` | `{rating: 1-5, comment?}` after resolution |

### 5.4 Identity-verified chatbot
`POST /api/v1/chat/messages` - public with rate limit; optional Bearer token for logged-in consumers.
Request: `{ "message": "Kodi katundu wanga wafika?", "locale": "ny", "tracking_no": "DP-2027-000123", "tracking_token": "..." }`
Response:
```json
{
  "data": {
    "session_id": "01J...",
    "intent": "track",
    "locale": "ny",
    "verified": true,
    "answer": "Parcel yanu DP-2027-000123 yafika ku Lilongwe pa 5 Jan 2027, 09:10. Mukuyembekezeka kuti itoleredwe...",
    "facts": [{"label": "Status", "value": "arrived", "source": "parcel_events:90410"}],
    "needs_verification": false,
    "verification_prompt": null,
    "logged_action_id": 5521
  }
}
```
Rules:
- Intents supported in v1: `track`, `delay_reason`, `complaint_help`, `consent_help`, `human_handoff`, `greeting/fallback`. Chichewa (`ny`) and English (`en`) keyword patterns; unknown input returns a helpful fallback and never invents an answer.
- Without a valid verification token/verified session, only the same masked information as public tracking is returned, with `needs_verification: true`. No personal data in prompts or answers before verification.
- Every request/response is written to `ai_actions` (redacted) with the intent, verification state and data sources used. Answers cite internal fact sources; no external AI model is called for parcel facts.
- Hand-off: `complaint_help` returns the complaint link/steps; `human_handoff` gives MACRA/operator contact guidance configured in settings.

## 6. MACRA regulatory API and officer mobile inbox (Layer 5)

Token type: MACRA role with MFA completed. Cross-tenant reads are audited (`cross_tenant_read`) with actor, endpoint and filters.

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/v1/macra/overview` | KPIs for period: parcels registered, on-time %, at-risk, delayed, open alerts by severity, open complaints, avg resolution hours, licence status counts, notification success. Every figure comes from a query; definitions shown in `meta.definitions` |
| GET | `/api/v1/macra/operators` | Operators with licence status and headline metrics |
| GET | `/api/v1/macra/operators/{id}/performance` | Scorecard: on-time %, avg delay, tracking completeness, complaint rate per 1,000, tariff mismatches, licence status, avg resolution time; each with numerator/denominator and period |
| GET | `/api/v1/macra/parcels` | Cross-tenant parcel search (tracking no, operator, status, service_state, risk_band, district, date) |
| GET | `/api/v1/macra/parcels/{id}` | Parcel detail with events, evidence trail, licence snapshot, tariff comparison, risk assessments |
| GET | `/api/v1/macra/alerts` | Alert inbox: filters `status`, `severity`, `type`, `operator_id`, `parcel_id`, `from`, `to`; sorted by severity/date |
| GET | `/api/v1/macra/alerts/{id}` | Alert with `explanation` (reasons, evidence, thresholds, rule version, recommended action) and action history |
| POST | `/api/v1/macra/alerts/{id}/actions` | `{action: acknowledge|request_info|escalate|resolve|override, note, reason?}`. `override` and `resolve` require a reason; writes `alert_actions`, `ai_actions.human_decision`, `audit_logs` |
| GET | `/api/v1/macra/traces` | Trace requests (auto and manual) with status and operator response |
| POST | `/api/v1/macra/parcels/{id}/traces` | Open a manual trace `{reason, due_at?}` |
| GET | `/api/v1/macra/complaints` | Complaint register with filters; cross-tenant |
| GET | `/api/v1/macra/complaints/{reference}` | Complaint detail, timeline, evidence metadata, linked parcel evidence trail |
| POST | `/api/v1/macra/complaints/{reference}/actions` | `{action: assign|note|escalate|resolve|reject, note, assigned_to?}` |
| POST | `/api/v1/macra/exports/complaints/{reference}` | Queues a complaint evidence bundle (JSON + CSV + file manifest with hashes). Returns export job id |
| GET | `/api/v1/macra/exports/{id}` | Export job status and signed, short-lived download link; each download audited |
| GET | `/api/v1/macra/reports/compliance` | Period report `format=json|csv`: sector KPIs, operator performance, alerts, complaints, revenue exceptions |
| GET | `/api/v1/macra/licences` | Operator licence records (current) |
| POST | `/api/v1/macra/licences/sync` | Trigger mock MACRA licensing connector sync (MACRA admin); returns run summary (upserted, unchanged, new) |
| GET | `/api/v1/macra/ai-actions` | AI/automation transparency log with human decisions |
| GET | `/api/v1/macra/audit-logs` | Audit log search (restricted role); read-only |
| GET | `/api/v1/macra/inbox` | Compact officer mobile inbox: high/critical alerts requiring action, unread escalations, trace updates |
| POST | `/api/v1/macra/inbox/{alert_id}/actions` | Same semantics as alert actions, optimised for the officer mobile app |

Alert resource example:
```json
{
  "data": {
    "id": 812,
    "public_id": "01J9Z...",
    "type": "delay_delayed",
    "severity": "high",
    "status": "open",
    "rule_code": "delay.severe.v1",
    "parcel": {"tracking_no": "DP-2027-000123", "operator": "Mock Courier A"},
    "title": "Parcel delayed beyond escalation threshold",
    "explanation": {
      "reasons": [
        {"code": "past_commitment", "label": "Commitment exceeded by 26 hours", "value": 26, "threshold": 12},
        {"code": "no_movement", "label": "No event recorded for 31 hours", "value": 31, "threshold": 24}
      ],
      "evidence": {
        "commitment_due_at": "2027-01-05T10:00:00Z",
        "last_event": {"type": "dispatched", "occurred_at": "2027-01-04T09:30:00Z"},
        "service_standard_id": 7,
        "thresholds": {"auto_trace_after_hours": 6, "escalate_after_hours": 12}
      },
      "rule_version": "risk-2027.01",
      "recommended_action": "Confirm trace status with operator and review route performance"
    },
    "trace": {"reference": "TR-2027-000045", "status": "awaiting_operator"},
    "detected_at": "2027-01-06T12:00:00Z"
  }
}
```

## 7. Planned web surfaces (non-API)
| Surface | Users | Route prefix | Main functions |
|---|---|---|---|
| MACRA command centre | macra_* | `/macra` | Overview, alerts inbox + detail, operators + scorecards, parcels (cross-tenant, audited), complaints + evidence, reports/export, licences + sync, AI actions, audit log, settings |
| Operator portal | operator_admin, branch_manager | `/portal` | Parcels, events, branches, agents, routes, tariffs, service standards, imports, API clients, notifications, sync status |
| Field capture app | agent | `/capture` (PWA) | Login, home, register parcel, scan, parcel detail, history queue + sync status, help |
| Consumer app | public/consumer | `/track`, `/app` (PWA) | Track, verify, timeline, chat, consent, complaints + upload, feedback |
| Officer mobile inbox | macra_* | `/officer` (PWA) | High-priority alerts, acknowledge/escalate/override, trace updates |

## 8. Outbound notifications and integrations
- Notifications are dispatched server-side (outbox) on `arrived` and `collected` (and complaint status changes) to consented contacts; providers are adapters. Demo uses `log`/simulated drivers; SMTP can be enabled with credentials.
- Licensing sync and evaluation are scheduled jobs; no inbound webhook is required in v1. A future webhook to operators for `alert.escalated` can be added without breaking v1.

## 9. OpenAPI and documentation deliverables
- `docs/openapi.yaml` - OpenAPI 3.1 with all `/api/v1` routes, schemas, auth schemes, examples, error responses.
- Interactive documentation route `/docs/api` (rendered from the OpenAPI file) and a downloadable collection for the demo.
- Contract tests: each route asserted against the spec (status codes, required fields) in the test suite.
- API change policy: additive changes within `v1`; breaking changes require `/api/v2`; deprecated endpoints announce `Deprecation`/`Sunset` headers.

## 10. Open API questions for the ToR
1. Prescribed endpoints, auth scheme, payload names or mandatory integration protocol (TOR-PENDING-02).
2. Whether a specific licensing system API contract must be mocked beyond status fields (TOR-PENDING-03).
3. Whether notification providers are prescribed or must be fully simulated in judging.
