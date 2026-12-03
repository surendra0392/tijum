# 09 — REST API V1 & Webhook Contracts (CG-01)

Machine-readable specification: `docs/api/openapi-v1.yaml`. Human reference: `docs/api/TIJUM_API_REFERENCE.md` (Section 6).

## 1. Customer API V1 Endpoints (`/api/v1/customer/kyc/*`)
Protected by `auth:sanctum` and `auth.customer`:
- `GET /customer/kyc/status` — Returns `{ summary, attempts }` (excludes all hidden hashes and raw payloads).
- `GET /customer/kyc/methods` — Returns `{ kyc_enabled, kyc_required_for_booking, provider_available, consent_version, privacy_notice_version, methods }` listing only operational methods.
- `POST /customer/kyc/sessions` — Middleware: `verified`, `throttle:kyc-initiate` (10/hr). Supports `Idempotency-Key` header/field. Returns `201` (new) or `200` (`replayed: true`), or `503 KYC_PROVIDER_UNAVAILABLE` if external provider is unreachable/misconfigured.
- `GET /customer/kyc/sessions/{reference}` — Refreshes and returns customer-scoped attempt state (404 for cross-customer references).
- `POST /customer/kyc/sessions/{reference}/cancel` — Cancels non-terminal attempt cleanly.
- `POST /customer/kyc/consent/withdraw` — Withdraws active KYC consents and revokes future booking verification eligibility without disrupting existing bookings.

## 2. Reservation & Payment Error Contract
When `CUSTOMER_KYC_ENABLED=true` and `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=true`, unverified calls to:
- `POST /api/v1/customer/reservations`
- `POST /api/v1/customer/reservations/{reference}/payment/initiate` (post-enforcement reservations)
return HTTP `422` with:
- `success: false`
- `code: "CUSTOMER_KYC_REQUIRED"`
- `error_code: "CUSTOMER_KYC_REQUIRED"`
- `errors.kyc`, `errors.kyc_status`, `errors.action_url: ["/customer/kyc"]`

## 3. Webhook Ingestion (`POST /webhooks/identity-verification/{provider}`)
- CSRF-exempted in `bootstrap/app.php` (`webhooks/*`).
- Rejects invalid or missing HMAC signatures with HTTP `403 INVALID_WEBHOOK_SIGNATURE`.
- Returns `{ status: "processed" | "duplicate" | "unmatched" | "ignored_revoked" | "ignored_out_of_order", duplicate: bool, attempt_reference }`.
