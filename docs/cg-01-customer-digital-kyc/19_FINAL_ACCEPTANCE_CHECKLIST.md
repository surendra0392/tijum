# 19 — Final Acceptance Checklist (CG-01R)

All items audited against the current repository state on `main` after CG-01R remediations and post-edit verification runs.

---

## 7-Part Classification Summary

### 1. Implemented & Verified Locally
- Complete CG-01 modular backend (`CustomerIdentityVerification`, `CustomerVerificationAttempt`, `CustomerKycConsent`, `CustomerKycEvent`, `CustomerKycWebhookEvent`), Web Inertia UI, Owner minimized badge, Admin Trust queue/detail + RBAC, and Mobile Expo KYC screens.
- Safe default rollout flags preserved in `.env.example`, `phpunit.xml`, and `phpunit.mysql.xml.dist`:
  - `CUSTOMER_KYC_ENABLED=false`
  - `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`
  - `CUSTOMER_KYC_PROVIDER=disabled`
  - `CUSTOMER_KYC_TEST_MODE=false`
- **PHPUnit KYC Feature Suite (`tests/Feature/Kyc/CustomerKycTest.php`):** **11/11 PASSED (192 assertions, 0 failures, 0 errors)**.
- **Tracked CI PHPUnit Suite (67 files via `scratch/phpunit.ci.xml` on SQLite `:memory:`):** **464 tests (437 passed, 27 MySQL-skipped, 3,603 assertions, 0 failures)**.
- **Static Analysis & Formatting:** `php vendor/bin/pint --dirty --format agent` (**PASSED**), `composer run lint:check` (**PASSED**), `php vendor/bin/phpstan analyse --no-progress` (**PASSED, 0 errors**).

### 2. Remediated in CG-01R
- **Dependency Vulnerabilities:** All 24 Composer advisories across 6 packages resolved via compatible updates (`laravel/framework` `v13.45.0`, `symfony/*` `v8.2.0`, `web-auth/webauthn-lib` `5.3.17`); `composer audit --no-interaction` returns **0 advisories**.
- **Decentro UIStream Contract:** Updated to `X-Signature` Base64 HMAC-SHA256, `uistream_map`, `callback_transaction_id`, `documents[]` `fetchStatus` validation (`PARTIAL_DOCUMENT_RETRIEVAL`), `isTerminal`, `consentGiven`, `responseKey`, and incomplete-evidence `ManualReview` fallback.
- **Cryptographic Key Isolation & Rotation:** Dedicated `CUSTOMER_KYC_HMAC_KEY` (required in production when KYC enabled) + `CUSTOMER_KYC_HMAC_PREVIOUS_KEYS` rotation across `CustomerKycMaskingService`, `CustomerKycOrchestrator`, `DecentroDigiLockerProvider`, and `SandboxTestIdentityVerificationProvider`.
- **UIDAI Compliance Hardening:** `XXXX-XXXX-last4` Aadhaar masking and non-raw-UID `"aadhaar:{last4}:{evidence}"` correlation hashing.
- **Identity Matching, Document Type Guard & Privacy:** `CustomerKycIdentityMatcher` (`IDENTITY_NAME_MISMATCH` -> `ManualReview`), `DOCUMENT_TYPE_MISMATCH` rejection, non-blocking `duplicate_identity_signal`, cross-account browser callback hijack rejection, and `ProfileController::destroy()` webhook metadata scrubbing.
- **Booking/Payment Concurrency Locks & Customer Appeals:** `lockForUpdate()` eligibility assertions inside `CreateReservation` & `InitiatePaymentOrder`, `kyc_verification_appeal` web + API support ticket category with URL prefill, and mobile appeal & `session_expired` recovery UI.

### 3. Verified Against MySQL 8
- **MySQL 8.0.46 Isolated Concurrency Suite (`phpunit.mysql.xml.dist --fail-on-skipped` against `tijum_test`):**
  - **32/32 tests PASSED, 0 skipped, 0 failures, 0 errors, 185 assertions** across:
    - `MySqlCustomerKycConcurrencyTest` (**5 tests**)
    - `MySqlReservationLockingTest` (**1 test**)
    - `MySqlInstantBookingConcurrencyTest` (**5 tests**)
    - `MySqlPaymentConcurrencyTest` (**7 tests**)
    - `MySqlSettlementConcurrencyTest` (**7 tests**)
    - `MySqlFinancialLedgerConcurrencyTest` (**4 tests**)
    - `MySqlCustomerRecoveryCodeConcurrencyTest` (**2 tests**)
    - `MySqlRelocationConcurrencyTest` (**1 test**)

### 4. Verified on Web & Mobile
- **Web Build & Checks:** `php artisan wayfinder:generate --with-form --no-interaction` (**PASSED**), `npx vp lint resources/js` (**0 warnings, 0 errors across 334 files**), `npm run types:check` (**0 errors**), `npm run build` (**2,720 modules built cleanly, 0 errors**).
- **Live Headless Chrome QA (`qa_kyc_browser.mjs` on port `8097`):** **13/13 pages clean** (1440px Light/Dark & 390px mobile; 0 console errors, 0 HTTP 5xx, 0 horizontal overflow) and **4/4 end-to-end interactive flows passed** (`unverified_reserve_gate_visible`, `customer_kyc_ui_session_and_signed_callback`, `kyc_appeal_support_ticket_prefill`, `owner_minimized_kyc_badge_no_pii`).
- **Mobile (`apps/mobile`) Checks:** `npm run lint` (**0 errors**), `npx tsc --noEmit` (**0 errors**), `npm test` (**216/216 tests passed across 85 suites**, including updated `customerKyc.test.ts`), `npx expo install --check` (**Dependencies are up to date**), `npx expo-doctor` (**20/20 checks passed**).

### 5. Externally Dependent / Staging Blocker
- Commercial Decentro tenant credentials (`DECENTRO_CLIENT_ID`, `DECENTRO_CLIENT_SECRET`, `DECENTRO_MODULE_SECRET`, `DECENTRO_WEBHOOK_SECRET`) and live Decentro DigiLocker staging/production sandbox handshake + signed webhook certification on `https://staging.tijum.com/webhooks/identity-verification/decentro_digilocker`.
- UIDAI OVSE / DigiLocker Requester entity registration & legal privacy policy counsel sign-off for Aadhaar verification in production.
- Signing certificates (Android SHA-256 keystore digest & Apple Team ID) for hosting `https://tijum.com/.well-known/assetlinks.json` and `apple-app-site-association`.
- EAS native Android/iOS build & physical device test for external browser-tab redirect back into the installed mobile app.

### 6. Intentionally Disabled by Default
- Customer KYC rollout (`CUSTOMER_KYC_ENABLED=false`), booking enforcement (`CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`), external provider (`CUSTOMER_KYC_PROVIDER=disabled`), and sandbox test mode (`CUSTOMER_KYC_TEST_MODE=false`) remain disabled across `.env.example`, `phpunit.xml`, and `phpunit.mysql.xml.dist` until external blockers above are cleared.

### 7. Not Authorized / Deferred
- Pushing commits to remote `origin/main` or deploying to staging/production servers (kept strictly local on `main` pending operator authorization).
- Adopting or deleting the 100 pre-existing untracked legacy test files in the working tree (preserved untouched; full reconciliation recorded in [`18_REGRESSION_TEST_RECONCILIATION_REPORT.md`](18_REGRESSION_TEST_RECONCILIATION_REPORT.md)).
