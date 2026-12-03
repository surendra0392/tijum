# 14 — Residual Risks & External Blockers (CG-01)

## 1. Externally Dependent Items (Not Verifiable in Local Workspace)
1. **Decentro / DigiLocker Commercial Credentials & Live Handshake:**
   - Local `.env` does not contain active `DECENTRO_CLIENT_ID`, `DECENTRO_CLIENT_SECRET`, `DECENTRO_MODULE_SECRET`, or `DECENTRO_WEBHOOK_SECRET`.
   - Live redirect to Decentro UIStream (`https://in.decentro.tech` / `in.staging.decentro.tech`), issuer DigiLocker OTP/consent inside the external WebView, and live inbound webhooks to `https://staging.tijum.com/webhooks/identity-verification/decentro_digilocker` are pending commercial credential provisioning and staging verification.
   - Code-level contract accuracy and HMAC webhook signature processing have been verified against HTTP mocks and the isolated HMAC-signed `SandboxTestIdentityVerificationProvider`.
2. **Expo EAS Native Device Builds & App Store / Deep Link Verification:**
   - Mobile TypeScript, ESLint, 216 Node unit tests, `expo install --check`, and `expo-doctor` (20/20 checks) passed locally.
   - Physical Android/iOS browser handoff (`Linking.openURL` -> Chrome Custom Tabs / SFSafariViewController -> `tijum://kyc/callback` or Android App Links `https://tijum.com/identity-verification`) requires a real EAS development/preview build and device run.
3. **Production Deployment & Staging Config Activation:**
   - Changes remain staged/committed locally on `main` only; pushing to `origin/main` or enabling `CUSTOMER_KYC_ENABLED=true` on production/staging requires explicit operator authorization.

## 2. Residual Technical Considerations & Advisories
- **Pre-Existing `composer audit` Advisories (24 across 6 packages):** Observed `composer audit` warnings on existing dependencies (`laravel/framework`, `web-auth/webauthn-lib`, etc.). Left untouched in compliance with repository rules forbidding unapproved dependency upgrades; recommended for scheduled maintenance patch upgrade.
- **Pre-Existing Untracked Test Files in Workspace:** The local workspace retains 66 pre-existing untracked legacy test files/folders outside git HEAD (`3c0e8f1`). All CI verification covered the complete git-tracked test suite alongside the new CG-01 tests, and untracked legacy files were excluded from staging/commits.
- **MySQL Lock-Wait Concurrency Verification:** `MySqlCustomerKycConcurrencyTest` is registered in `phpunit.mysql.xml.dist` and verified to skip cleanly on SQLite `:memory:`. Executing it directly against a MySQL 8 `*_test` database validates InnoDB row locking under live staging CI.
