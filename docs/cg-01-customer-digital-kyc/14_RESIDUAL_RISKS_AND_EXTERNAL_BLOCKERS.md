# 14 — Residual Risks & External Blockers (CG-01R)

## 1. Externally Dependent Blockers (Outside Local Workspace)
1. **Decentro / DigiLocker Commercial Credentials & Live Staging Certification:**
   - Local `.env` does not contain live `DECENTRO_CLIENT_ID`, `DECENTRO_CLIENT_SECRET`, `DECENTRO_MODULE_SECRET`, or `DECENTRO_WEBHOOK_SECRET`.
   - `DecentroDigiLockerProvider` is reconciled against official Decentro UIStream docs (`X-Signature` Base64 HMAC-SHA256, `uistream_map`, `documents[]` `fetchStatus`, `isTerminal`, `consentGiven`, `callback_transaction_id`), and tested via sanitized mocks, but live end-to-end staging handshake (`https://in.staging.decentro.tech/v2/kyc/workflows/uistream` and inbound webhook delivery to `https://staging.tijum.com/webhooks/identity-verification/decentro_digilocker`) remains blocked pending commercial provisioning.
2. **UIDAI OVSE Compliance Onboarding & Legal Counsel Approval:**
   - Technical controls (consent versioning, `XXXX-XXXX-last4` Aadhaar masking, non-raw-UID hashing, alternative `AlternativeManualReview` fallback, zero raw Aadhaar persistence) are implemented, while organizational UIDAI OVSE registration (`ovse.uidai.gov.in`) and legal privacy notice sign-off remain external prerequisites prior to enabling Aadhaar in production.
3. **Host `.well-known` Files & EAS Native Device Verification:**
   - `public/.well-known` does not currently host `assetlinks.json` (requires signed release Android APK SHA-256 fingerprint) or `apple-app-site-association` (requires Apple Team ID). Custom URL scheme `tijum://kyc/callback` and sanitized deep-link handling are unit-tested (`216/216` passing), while physical device Chrome Custom Tabs / `ASWebAuthenticationSession` validation awaits an EAS build.
4. **Deployment & Feature Flag Activation:**
   - All changes remain local on `main`; pushing to `origin/main` or enabling `CUSTOMER_KYC_ENABLED=true` on staging/production requires explicit operator authorization.

## 2. Resolved CG-01R Risk Items
- **Composer Security Advisories (Previously 24 across 6 packages):** **RESOLVED** — patched cleanly (`laravel/framework` `v13.45.0`, `symfony/*` `v8.2.0`, `web-auth/webauthn-lib` `5.3.17`); `composer audit` returns `0` advisories (`16_DEPENDENCY_SECURITY_ADVISORY_REGISTER.md`).
- **MySQL 8 Concurrency Verification (Previously Skipped Under SQLite):** **RESOLVED** — all `32/32` concurrency tests in `phpunit.mysql.xml.dist` passed (`0` skipped, `0` failures) against isolated MySQL 8.0.46 `tijum_test` (`18_REGRESSION_TEST_RECONCILIATION_REPORT.md`).
- **Untracked Legacy Test Reconciliation:** **DOCUMENTED** — all 100 untracked workspace test files reconciled against Phase 21 baseline & commit `56c59ca` (`18_REGRESSION_TEST_RECONCILIATION_REPORT.md`); zero untracked files deleted or weakened, zero KYC regressions.
