# 12 — Automated Test & Verification Report (CG-01R)

This report records verified automated checks executed after all **CG-01R** fixes.

## 1. Backend Feature, Tracked CI, Untracked Legacy & MySQL 8 Concurrency Tests (`PHPUnit 12.5.43`)
- **CG-01R Feature Suite (`tests/Feature/Kyc/CustomerKycTest.php`):**
  - Command: `php vendor/bin/phpunit tests/Feature/Kyc/CustomerKycTest.php`
  - Result: **PASSED** — **11 tests, 11 passed, 192 assertions, 0 failures, 0 errors** (`5568ms`).
  - Covers default disabled behavior, web/API booking & payment `CUSTOMER_KYC_REQUIRED` gating, preserved pre-enforcement booking rights, consent ledger, idempotent sessions, Decentro UIStream `X-Signature` Base64 HMAC webhooks & `documents[]` `fetchStatus` / `isTerminal` / `PARTIAL_DOCUMENT_RETRIEVAL`, UIDAI `XXXX-XXXX-last4` masking, non-raw-UID Aadhaar hashing, `CustomerKycIdentityMatcher` (`IDENTITY_NAME_MISMATCH` -> `ManualReview`), `DOCUMENT_TYPE_MISMATCH`, non-blocking `duplicate_identity_signal`, `CUSTOMER_KYC_HMAC_KEY` rotation (`hmac_previous_keys`), cross-account callback rejection, account-deletion webhook scrubbing, `kyc_verification_appeal` support prefill/API, admin RBAC, immutable `CustomerKycEvent` ledger, and `tijum:kyc:maintain` expiry command.
- **MySQL 8.0.46 Isolated Concurrency Suite (`phpunit.mysql.xml.dist`):**
  - Command: `$env:DB_CONNECTION="mysql"; $env:DB_DATABASE="tijum_test"; php artisan migrate:fresh --no-interaction; php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped`
  - Result: **PASSED** — **32 tests, 32 passed, 185 assertions, 0 skipped, 0 failures, 0 errors** (`62902ms`), including all 5 tests in `tests/Feature/Kyc/MySqlCustomerKycConcurrencyTest.php`.
- **Git-Tracked CI Suite (67 files via `scratch/phpunit.ci.xml` on SQLite `:memory:`):**
  - Result: **PASSED** — **464 tests, 437 passed, 3,603 assertions, 27 skipped, 0 failures, 0 errors** (`181139ms`). All 27 skipped cases are the MySQL-only InnoDB lock tests verified **32/32 PASSED** above on `tijum_test`.
- **Untracked Workspace Legacy Suite (100 files via `scratch/phpunit.untracked.xml` on SQLite `:memory:`):**
  - Result: **516 tests, 505 passed, 6,036 assertions, 6 skipped, 5 failed** (see full file-by-file reconciliation in `18_REGRESSION_TEST_RECONCILIATION_REPORT.md` — 0 KYC regressions).

## 2. Static Analysis, Formatting & Dependency Security Audit
- **Laravel Pint:** `php vendor/bin/pint --dirty --format agent` & `composer run lint:check` — **PASSED**.
- **PHPStan (`php vendor/bin/phpstan analyse --no-progress`):** **PASSED** — **0 errors**.
- **Composer Security Audit (`composer audit --no-interaction`):** **PASSED** — exits `0` reporting **"No security vulnerability advisories found."** after compatible updates (`laravel/framework` `v13.45.0`, `symfony/*` `v8.2.0`, `web-auth/webauthn-lib` `5.3.17`).

## 3. Web Frontend Build & Static Checks
- **Wayfinder Type Generation:** `php artisan wayfinder:generate --with-form --no-interaction` — **PASSED**.
- **Frontend Linter (`npx vp lint resources/js`):** **PASSED** — **0 warnings, 0 errors** across 334 files (`4.8s`).
- **TypeScript (`npm run types:check`):** **PASSED** — **0 errors**.
- **Production Bundle (`npm run build` -> `vp build`):** **PASSED** — **2,720 modules built** (`1m 4s`, 0 errors).

## 4. Mobile App (`apps/mobile`) Verification
- **ESLint (`npm run lint`):** **PASSED** — 0 errors.
- **TypeScript (`npx tsc --noEmit`):** **PASSED** — 0 errors.
- **Node Unit Suite (`npm test`):** **PASSED** — **216 tests, 85 suites, 216 passed, 0 failed**.
- **Expo Checks:** `npx expo install --check` (**Dependencies are up to date**) and `npx expo-doctor` (**20/20 checks passed. No issues detected!**).
