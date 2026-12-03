# 11 — Rollout Feature Flags & Rollback Plan (CG-01)

## 1. Environment Configuration Flags (`config/tijum.php` -> `customer_kyc`)

| Env Variable | Safe Default | Purpose |
|---|---|---|
| `CUSTOMER_KYC_ENABLED` | `false` | Master switch enabling KYC UI initiation and endpoints |
| `CUSTOMER_KYC_REQUIRED_FOR_BOOKING` | `false` | Enforces verified KYC on `CreateReservation` & `InitiatePaymentOrder` |
| `CUSTOMER_KYC_PROVIDER` | `disabled` | Selects active provider (`disabled`, `decentro`, `sandbox` [non-prod only]) |
| `CUSTOMER_KYC_TEST_MODE` | `false` | Required alongside `sandbox`; strictly ignored/rejected in `production` |
| `CUSTOMER_KYC_MANUAL_REVIEW_ENABLED` | `true` | Enables trust-team alternative verification path |
| `CUSTOMER_KYC_SESSION_TTL_MINUTES` | `15` | Attempt expiry window |
| `CUSTOMER_KYC_VALIDITY_DAYS` | `365` | Duration before verified customer requires renewal |
| `CUSTOMER_KYC_LEGACY_GRACE_ENABLED` | `true` | Exempts pre-enforcement awaiting-payment reservations from KYC payment block |
| `CUSTOMER_KYC_ENFORCEMENT_EFFECTIVE_AT` | `null` (ISO-8601) | Cutoff timestamp dividing pre-enforcement legacy bookings from enforced bookings |

## 2. Phased Production Rollout Sequence
1. **Stage 0 (Current Deployed Default):** `CUSTOMER_KYC_ENABLED=false`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`, `CUSTOMER_KYC_PROVIDER=disabled`. Zero impact on existing booking traffic.
2. **Stage 1 (Staging Live Provider Validation):** Set Decentro sandbox credentials + `CUSTOMER_KYC_ENABLED=true`, `CUSTOMER_KYC_PROVIDER=decentro`, test full DigiLocker OAuth/UIStream round-trip + HMAC webhook delivery on `https://staging.tijum.com`.
3. **Stage 2 (Voluntary Soft Launch):** On production, set `CUSTOMER_KYC_ENABLED=true`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`, `CUSTOMER_KYC_PROVIDER=decentro` with production credentials so customers can verify proactively without blocking bookings.
4. **Stage 3 (Mandatory Enforcement with Legacy Grace):** Record `CUSTOMER_KYC_ENFORCEMENT_EFFECTIVE_AT` timestamp and set `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=true` (`CUSTOMER_KYC_LEGACY_GRACE_ENABLED=true`) so new reservations enforce KYC while pre-cutoff awaiting-payment reservations settle normally.

## 3. Instant Zero-Downtime Rollback
- To lift booking gates immediately during a provider outage or incident: set `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false` and clear config cache (`php artisan config:cache`).
- To disable session creation completely while keeping existing read history intact: set `CUSTOMER_KYC_ENABLED=false` and `CUSTOMER_KYC_PROVIDER=disabled`. Database schema is forward-only and additive — no destructive schema rollback is needed.
