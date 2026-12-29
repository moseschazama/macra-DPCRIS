# API Specification – implemented contract

- **Status date:** 29 December 2026
- **Scope:** This document describes the API that exists in `routes/api.php` and `routes/web.php` today. It replaces the earlier planning draft. A machine-readable OpenAPI 3 file is still pending; until it exists, this page and `/api-docs` are the contract.
- **Base path:** `/api/v1` for the JSON API. Operator, MACRA, customer and merchant screens are server-rendered web routes and are not part of the JSON contract.
- **Format:** JSON in, JSON out. Timestamps are ISO 8601 UTC. Money is MWK.

## 1. Authentication and headers

| Client | How it authenticates | Headers |
|---|---|---|
| Field agent, customer, staff (API) | Laravel Sanctum bearer token from `/auth/login` or `/auth/register` | `Authorization: Bearer <token>` |
| Operator integration (Layer 3) | API key and secret issued in `/operator/api-clients` | `X-API-Key: <key_id>`, `X-API-Secret: <secret>` |
| Public tracking and complaints | No key | none |
| Verified parcel details | One-time code, then a short-lived verification token | `X-Verification-Token: <token>` |

Token abilities: `agent` for field agents, `consumer` for customers, the staff role name for staff, and scopes for API clients (`parcels.write`, `parcels.read`, `licence.read`).

Rate limits:

| Limiter | Limit | Where |
|---|---|---|
| `login` | 10 requests per minute per IP | login, register, MFA |
| `public-api` | 120 requests per minute per IP | all `/public/*` routes |
| API client | per-client `rate_limit_per_minute` | every `/connector/*` route |

## 2. Errors

Errors use a small JSON body, not the `data` envelope of the old draft:

```json
{ "error": "not_found", "message": "No parcel found with that tracking number." }
```

| HTTP | `error` examples | Meaning |
|---|---|---|
| 401 | `missing_credentials`, `invalid_credentials`, `mfa_required` | Authentication failed or a second factor is needed |
| 403 | `client_inactive`, `insufficient_scope`, `account_inactive`, `agent_inactive`, `device_revoked` | Authenticated but not permitted |
| 404 | `not_found` | Record not found, including cross-tenant lookups |
| 409 | `duplicate_client_uuid` | The same client parcel UUID belongs to another operator |
| 422 | validation messages, `rate_limited` payloads from sync | Validation failure; the `errors` object names each field |
| 429 | `rate_limited` | Rate limit exceeded; `Retry-After` is set for API clients |

## 3. Authentication endpoints

### `POST /api/v1/auth/login`

Body: `email`, `password`, optional `device_name`, `device_uuid`, `platform`, and `totp_code` for MACRA accounts.

```json
{
  "token": "1|...",
  "token_type": "Bearer",
  "abilities": ["agent"],
  "user": { "id": 7, "name": "Field Agent", "email": "agent@mkc.mock", "roles": ["agent"] },
  "agent": { "id": 1, "operator_id": 1, "branch_id": 1, "employee_no": "MKC-AGT-001" },
  "device": { "uuid": "demo-device-mkc-001" }
}
```

MACRA accounts must already have confirmed MFA. Without `totp_code` the response is `401 mfa_required`; without confirmed MFA setup it is `403 mfa_setup_required`. A revoked agent device returns `403 device_revoked`.

### `POST /api/v1/auth/register`

Consumer self-registration only. Body: `name`, `phone`, `email`, `password`, `password_confirmation`, optional `device_name`.

Returns `201` with `token`, `abilities: ["consumer"]` and `user`. The endpoint always creates the `consumer` role; any requested role or ability in the body is ignored. This is tested in `ApiAccountTest::test_mobile_registration_cannot_create_an_agent_account`.

### `GET /api/v1/auth/me`

Returns the current user, roles, operator and branch, and the agent record when one exists.

### `POST /api/v1/auth/logout`

Revokes the current token.

## 4. Agent endpoints (Layer 1 → Layer 2)

Requires an `agent` token. All data is scoped to the agent's operator.

### `GET /api/v1/agent/bootstrap`

Returns the agent, operator and branch, `districts` (`id`, `name`, `region`), `event_types`, `service_types`, the agent's 40 most recent parcels, and `server_time`. Tariffs are not included yet (gap P1-05).

### `GET /api/v1/agent/parcels`

Same parcel payload without the reference data.

### `POST /api/v1/agent/sync`

Idempotent offline batch. Body:

```json
{
  "batch_id": "8b1c0f8e-2b7a-4d4a-9d3b-0f6a7e2c9a11",
  "device_uuid": "demo-device-mkc-001",
  "parcels": [
    {
      "client_parcel_uuid": "6f1a...",
      "sender_name": "Test Sender",
      "sender_phone": "+265991234567",
      "sender_email": "sender@example.invalid",
      "receiver_name": "Test Receiver",
      "receiver_phone": "+265992222333",
      "origin_district_id": 1,
      "destination_district_id": 2,
      "service_type": "standard",
      "weight_kg": 2.5,
      "applied_tariff_mwk": 5500,
      "registered_at": "2026-12-29T09:30:00Z",
      "consents": { "sender": { "sms": true }, "receiver": { "sms": true, "whatsapp": true } }
    }
  ],
  "events": [
    {
      "client_event_id": "b0d1...",
      "tracking_no": "DP-2026-000001",
      "type": "dispatched",
      "occurred_at": "2026-12-29T10:05:00Z",
      "notes": "Collected from sender",
      "district_id": 1
    }
  ]
}
```

Rules:

- `client_parcel_uuid` and `client_event_id` must be client-generated UUIDs. Repeat submissions return `duplicate`, not a second record.
- An event needs `tracking_no` or `client_parcel_uuid`; an unknown parcel is rejected with `parcel_not_found`.
- Repeating the same `batch_id` returns the stored result with `"duplicate_batch": true`.

Result:

```json
{
  "batch_id": "8b1c0f8e-...",
  "received_at": "2026-12-29T10:06:00Z",
  "summary": { "events_received": 2, "accepted": 2, "duplicates": 0, "rejected": 0 },
  "parcels": [
    { "index": 0, "status": "accepted", "tracking_no": "DP-2026-000001", "parcel_id": 42, "public_id": "..." }
  ],
  "events": [
    { "index": 0, "status": "duplicate", "event_id": 77, "sequence": 3 }
  ]
}
```

Each result carries `index` so the app can map it back to the queued item. Status values: `accepted`, `duplicate`, `rejected`.

## 5. Customer endpoints

Requires a `consumer` token. An agent token receives `403` (tested in `ApiAccountTest::test_agent_token_cannot_read_the_customer_parcel_centre`).

### `GET /api/v1/customer/parcels`

Parcels matched by the customer's phone hash or email hash, newest first, up to 100. Each row has `tracking_no`, `operator`, `origin`, `destination`, `status`, `status_label`, `service_state`, `role` (`sender` or `receiver`), `registered_at`, `commitment_due_at`, `delivered_at` and `last_event`.

### `GET /api/v1/customer/complaints`

Complaints filed by the signed-in customer, up to 50, with `reference`, `category`, `status`, `status_label`, `operator`, `tracking_no`, `created_at`, `resolved_at` and `resolution_summary`.

## 6. Public endpoints (Layer 4)

No key. Rate limited to 120 requests per minute per IP.

| Method | Path | Purpose |
|---|---|---|
| GET | `/public/districts` | District list for forms |
| GET | `/public/parcels/{trackingNo}` | Masked tracking view; add a verification token for full details |
| POST | `/public/parcels/{trackingNo}/verification` | Start one-time-code verification: `contact_type` (`sender` or `receiver`) |
| POST | `/public/verification/{sessionPublicId}` | Submit `code` (6 digits); returns a verification token |
| POST | `/public/parcels/{trackingNo}/chat` | Chatbot question about the parcel; needs the verification token |
| POST | `/public/complaints` | Create a complaint: `name`, `phone`, optional `email`, `tracking_no`, `category`, `description`, optional `priority` |
| GET | `/public/complaints/{reference}` | Complaint status and timeline |

Tracking returns the masked sender and receiver names and phones, the service state, the commitment due time, and a timeline. `demo_code` is returned by the verification start endpoint only when `DPCRIS_REVEAL_OTP` is on; switch it off for a realistic demonstration.

Chatbot rules: it answers from the stored parcel only, needs a verified session, and replies with a rule version. It refuses other people's parcels and unknown questions.

## 7. Operator connector endpoints (Layer 3)

Headers: `X-API-Key`, `X-API-Secret`. The client is bound to one operator.

| Method | Path | Scope | Purpose |
|---|---|---|---|
| POST | `/connector/parcels` | `parcels.write` | Register one parcel. Optional `Idempotency-Key` header; a repeated `client_parcel_uuid` returns `200` with `created: false` |
| POST | `/connector/parcels/csv` | `parcels.write` | Upload a CSV file `file`; headers are mapped via `dpcris.import.profiles` |
| GET | `/connector/parcels/{trackingNo}` | `parcels.read` | Read one parcel of this operator |
| GET | `/connector/licence` | `licence.read` | Current licence snapshot and the mock licensing source |

Parcel registration body: `sender_name`, `sender_phone`, optional `sender_email`, `receiver_name`, `receiver_phone`, optional `receiver_email`, `origin_district_id`, `destination_district_id`, `service_type` (`standard`, `express`, `freight`, `cross_border`), `weight_kg` (0.001–1000), optional `applied_tariff_mwk`, `declared_value_mwk`, `registered_at`, and `consents.sender|receiver.sms|whatsapp|email`.

CSV import response: run id, status (`completed` or `failed`), `total_rows`, `accepted_rows`, `rejected_rows`, `duplicate_rows` and the per-row errors. The reject list is visible in `/operator/imports/{run}`.

## 8. Server-rendered web routes (not JSON)

| Area | Prefix | Guard |
|---|---|---|
| Public site | `/`, `/track`, `/chat`, `/complaints`, `/send`, `/service-points`, `/register`, `/privacy`, `/help`, `/api-docs` | none |
| Sign-in | `/login`, `/logout`, `/mfa/*`, `/password` | session, TOTP for staff |
| Customer account | `/account/*` | `consumer` role |
| Merchant | `/merchant/*`, `/merchants/register` | `merchant` role |
| Field agent PWA | `/agent` | `agent` role and MFA |
| Operator portal | `/operator/*` | `operator_admin` or `branch_manager` plus permissions |
| MACRA command centre | `/macra/*` | `macra_admin` or `macra_officer` plus MFA and permissions |

Export and print routes (HTML pages above, file responses here):

| Route | Returns | Guard |
|---|---|---|
| `GET /macra/reports/export/csv?period=YYYY-MM` | CSV attachment, operator performance plus fee and revenue figures | `reports.view` |
| `GET /macra/reports/export/pdf?period=YYYY-MM` | PDF attachment with the same figures | `reports.view` |
| `GET /operator/reports/export/csv?period=YYYY-MM` | CSV attachment for the signed-in operator | `reports.view` |
| `GET /operator/reports/export/pdf?period=YYYY-MM` | PDF attachment for the signed-in operator | `reports.view` |
| `GET /operator/parcels/{parcel}/label` | Printable 100 mm × 150 mm label with QR code | `parcels.view`, own operator |

Agent QR label:

```
GET /api/v1/agent/parcels/{trackingNo}/label
Authorization: Bearer <agent token>

200
{
  "label": {
    "tracking_no": "DP-2026-000123",
    "operator": "MKC National Couriers (MOCK)",
    "route": "Lilongwe → Blantyre",
    "service_type": "Express",
    "weight_kg": "2.50 kg",
    "charge_mwk": "MWK 7,500.00",
    "registered_at": "2026-12-29T09:15:00+02:00",
    "payload": "https://dpcris.mw/track?tracking_no=DP-2026-000123",
    "matrix": ["11111110011010100111001111111", "..."],
    "web_label_url": "https://dpcris.mw/operator/parcels/12/label"
  }
}
```

`matrix` holds one string per QR row, `1` for a dark module. The payload is a public tracking link and carries no personal data. A parcel on another operator account returns `404`.

## 9. Contract gaps to close

1. OpenAPI 3 file and `/api-docs` generated from it (P2-14, P3-12).
2. Documented examples for the operator portal write actions.
3. JSON endpoints for the MACRA fee, declaration and reconciliation screens (P2-18, P2-19, P3-14); the web screens work today, but the API is HTML only.
4. File import for fee and revenue records (P3-14).
5. Webhook or polling contract for notification delivery reports.
