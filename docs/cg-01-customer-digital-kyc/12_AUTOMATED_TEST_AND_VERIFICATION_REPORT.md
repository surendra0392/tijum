# 12 — Automated Test & Verification Report (CG-01)

This report records only verified automated checks executed after final CG-01 edits.

## 1. Backend Feature & Concurrency Tests (`PHPUnit 12.5.43`)
- **CG-01 Feature Suite (`tests/Feature/Kyc/CustomerKycTest.php`):**
  - Command: `php vendor/bin/phpunit tests/Feature/Kyc/CustomerKycTest.php`
  - Result: **PASSED** — **9 tests, 9 passed, 140 assertions, 0 failures, 0 errors** (`5333ms`).
  - Covered behaviors:
    1. Default `disabled` mode permits booking and suppresses non-operational digital methods while exposing alternative manual review.
    2. Enforced KYC permits home/property browsing, customer API registration, login, and profile access, while blocking unverified new web & API reservations with `CUSTOMER_KYC_REQUIRED` (HTTP 422 on API, preserved inputs + `kyc` / `kyc_action_url` error bag on web).
    3. Payment initiation blocking on post-enforcement bookings vs legacy pre-enforcement reservation grace, alongside unrestricted read/cancel access on existing bookings.
    4. Mandatory explicit consent recording (`customer_kyc_consents`), `Idempotency-Key` session replay, tampered callback signature rejection, signed sandbox callback verification returning to preserved `return_url`, encrypted name storage (ciphertext verified raw in DB), and booking unlock.
    5. HMAC webhook signature validation (403 on invalid signature), `provider_event_id` deduplication, masked identifier persistence (`XXXX-9123`), and out-of-order stale failure downgrade prevention.
    6. Cross-customer IDOR rejection (404), Owner-vs-Customer guard isolation (403), Customer-vs-Admin console isolation (redirect to `admin.login`), and production-mode prohibition of `sandbox` provider (`InvalidProviderConfigurationException`).
    7. `DecentroDigiLockerProvider` HTTP 503 graceful degradation (`503 KYC_PROVIDER_UNAVAILABLE`), UIStream session creation mock, HMAC webhook (`X-Decentro-Signature`) verification, and raw 12-digit Aadhaar scrubbing in `customer_kyc_webhook_events`.
    8. Role matrix (`Finance` 403, `PropertyVerification` can review/approve-manual & cannot revoke 403, `SuperAdmin` can revoke), `CustomerKycEvent` update/delete immutability (`LogicException`), and privacy consent withdrawal wiping verified attributes.
    9. `CustomerKycMaskingService` array/text redaction, profile legal-name change triggering `reverification_required`, and `php artisan tijum:kyc:maintain` expiring overdue sessions and expired verifications.
- **Full Git-Tracked CI Suite + CG-01 Tests:**
  - Command: `php vendor/bin/phpunit --configuration .../scratch/phpunit.ci.xml --no-progress` (all git-tracked `tests/Feature` + `tests/Unit` files plus `tests/Feature/Kyc/CustomerKycTest.php` and `tests/Feature/Kyc/MySqlCustomerKycConcurrencyTest.php`)
  - Result: **PASSED** — **459 tests, 435 passed, 3552 assertions, 24 skipped, 0 failures, 0 errors** (`194757ms`).
  - *Scope note:* The 24 skipped tests are MySQL-only `*_test` DB lock concurrency tests (including 2 in `tests/Feature/Kyc/MySqlCustomerKycConcurrencyTest.php`) which call `markTestSkipped()` on SQLite `:memory:`. In addition, the workspace contains 66 pre-existing untracked legacy test files/folders excluded from git HEAD (`3c0e8f1`).

## 2. Static Analysis, Formatting & Database Migrations
- **PHPStan (`php vendor/bin/phpstan analyse --no-progress`):** **PASSED** — 0 errors.
- **Database Migration Verification:** `php artisan migrate:fresh --no-interaction` on isolated scratch SQLite database **PASSED** cleanly across all 97 migrations including `2026_12_04_000100_create_customer_identity_verification_tables`.
- **Composer Security Audit (`composer audit --no-interaction`):** Exited `1` reporting **24 pre-existing vulnerability advisories across 6 packages** (`laravel/framework`, `web-auth/webauthn-lib`, etc.); no dependencies were added or modified in CG-01 per repository rules.

## 3. Web Frontend Build & Static Checks
- **Wayfinder Type Generation:** `php artisan wayfinder:generate --with-form --no-interaction` — **PASSED** (regenerated `resources/js/actions` and `resources/js/routes`).
- **Frontend Linter (`npx vp lint resources/js`):** **PASSED** — **0 warnings, 0 errors** across 334 files (`10.4s`).
- **TypeScript (`npm run types:check` -> `tsc --noEmit`):** **PASSED** — **0 errors**.
- **Production Bundle (`npm run build` -> `vp build`):** **PASSED** — 2720 modules built (`1m 4s`).

## 4. Mobile App (`apps/mobile`) Verification
- **ESLint (`npm run lint`):** **PASSED** — 0 errors.
- **TypeScript (`npx tsc --noEmit`):** **PASSED** — 0 errors.
- **Node Unit Suite (`npm test` -> `node --experimental-strip-types --test __tests__/*.test.ts`):** **PASSED** — **216 tests, 85 suites, 216 passed, 0 failed**.
- **Dependency & Doctor Checks:**
  - `npx expo install --check`: **Dependencies are up to date**.
  - `npx expo-doctor`: **20/20 checks passed. No issues detected!**
