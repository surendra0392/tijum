# 20 — External Activation & Onboarding Checklist (CG-01)

This checklist covers all external accounts, credentials, legal approvals, mobile deep-link certificates, and staged rollout steps required before enabling Customer Digital KYC in staging or production. **Never commit or paste genuine secrets, tokens, or certificate private keys into source control or documentation.**

---

## 1. Decentro Commercial Account & Contractual Setup
- [ ] Execute commercial onboarding and KYC/UIStream service addendum with Decentro for Indian DigiLocker workflows.
- [ ] Confirm contracted pricing tier, rate limits, SLA thresholds, and permitted `uistream` modules on TIJUM's merchant account.
- [ ] Verify written contractual confirmation of permitted DigiLocker `docType` codes enabled for TIJUM's tenant (`ADHAR`, `DRVLC`, and whether any additional issuer documents are contracted).

## 2. Sandbox Credentials & DigiLocker UIStream Activation
- [ ] Provision isolated Decentro **staging/sandbox** credentials:
  - `CUSTOMER_KYC_PROVIDER_BASE_URL=https://in.staging.decentro.tech`
  - `CUSTOMER_KYC_CLIENT_ID=<decentro-staging-client-id>`
  - `CUSTOMER_KYC_CLIENT_SECRET=<decentro-staging-client-secret>`
  - `CUSTOMER_KYC_MODULE_SECRET=<decentro-staging-kyc-module-secret>`
  - `CUSTOMER_KYC_WEBHOOK_SECRET=<decentro-staging-webhook-hmac-secret>`
- [ ] Confirm `DIGILOCKER` and `DIGILOCKER_AADHAAR` UIStreams are active on Decentro's staging tenant before testing live redirects (`https://in.staging.decentro.tech/v2/kyc/workflows/uistream`).

## 3. Supported Alternative Documents Policy
- [ ] Keep **mandatory booking KYC (`CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`) disabled in production** until a viable non-Aadhaar verification flow is confirmed operational alongside alternative review SLAs.
- [ ] Verify DigiLocker Driving Licence (`DRVLC`) works smoothly in staging.
- [ ] For **Voter ID (`voter_id`)**, **Indian Passport (`indian_passport`)**, and **Foreign Passport (`foreign_passport`)**, confirm Trust & Safety staffing and SLAs for admin-executed `AlternativeManualReview` (evidence-backed review in `/admin/customer-kyc`), since Decentro DigiLocker UIStream does not natively auto-verify Foreign Passports and unverified DigiLocker `docType` mappings (`VOTER`, `PASSP`) are deliberately excluded.
- [ ] Do not expose unverified automated document types in `config/tijum.php` without staged integration testing first.

## 4. Webhook & Callback Configuration
- [ ] Register TIJUM's staging webhook URL in Decentro's dashboard:
  - `https://staging.tijum.com/webhooks/identity-verification/decentro_digilocker`
- [ ] Register TIJUM's production webhook URL separately prior to go-live:
  - `https://tijum.com/webhooks/identity-verification/decentro_digilocker`
- [ ] Confirm webhook signing configuration matches TIJUM defaults:
  - `CUSTOMER_KYC_WEBHOOK_SIGNATURE_HEADER=X-Signature`
  - `CUSTOMER_KYC_WEBHOOK_SIGNATURE_ENCODING=base64`
- [ ] Execute at least one live staging DigiLocker test verification per enabled document (`aadhaar`, `driving_licence`) verifying raw JSON HMAC validation, `callback_transaction_id` idempotency, `documents[]` `fetchStatus`, consent denial (`consentGiven: false`), and partial document failure handling.

## 5. KYC-Specific HMAC Secret Generation & Storage
- [ ] Generate a cryptographically random, minimum 32-byte key dedicated exclusively to `CUSTOMER_KYC_HMAC_KEY` (completely distinct from `APP_KEY` and Razorpay secrets):
  - Example generation command in secure ops shell: `openssl rand -hex 32` (store ONLY in environment secret manager — never in Git or `.env.example`).
- [ ] Store `CUSTOMER_KYC_HMAC_KEY` in staging and production runtime secret stores independently.
- [ ] Confirm `CUSTOMER_KYC_HMAC_PREVIOUS_KEYS` rotation workflow is tested before rotating `CUSTOMER_KYC_HMAC_KEY` (place outgoing key in `CUSTOMER_KYC_HMAC_PREVIOUS_KEYS` until in-flight 15-minute `expires_at` windows close).

## 6. Staging Environment Isolation
- [ ] Use completely separate Decentro staging credentials, `CUSTOMER_KYC_HMAC_KEY`, and database (`*_test` / staging DB) from production.
- [ ] Never configure `CUSTOMER_KYC_PROVIDER=sandbox` or `CUSTOMER_KYC_TEST_MODE=true` in production (enforced in code by `IdentityVerificationProviderManager::provider()` and `SandboxTestIdentityVerificationProvider::isAvailable()`, both strictly rejecting production activation).

## 7. UIDAI & DigiLocker Organizational Requirements
- [ ] Complete UIDAI Offline Verification Seeking Entity (OVSE) / DigiLocker Requester registration on `ovse.uidai.gov.in` before enabling `aadhaar` in production.
- [ ] Verify operational compliance with UIDAI rules:
  - Explicit informed customer consent captured (`customer_kyc_consents`).
  - Aadhaar masked display strictly `XXXX-XXXX-<last4>` everywhere; never store 12-digit raw UIDs or raw XML/biometrics.
  - Alternative verification remains available so services are never denied solely for choosing non-Aadhaar IDs.

## 8. Applicable Privacy & Legal Approvals
- [ ] Obtain legal counsel sign-off on TIJUM's Identity Verification Consent copy (`consent_version=2026.1`) and Privacy Notice (`privacy_notice_version=2026.1`).
- [ ] Confirm Grievance Officer contact details on `/grievance-redressal` and support escalation SLAs for `kyc_verification_appeal` tickets.
- [ ] Confirm retention period (`CUSTOMER_KYC_RETENTION_DAYS=365`) and scheduler execution of `php artisan tijum:kyc:maintain` (every 10 minutes via `routes/console.php`) match TIJUM's legal retention policy.

## 9. Android App Links (`/.well-known/assetlinks.json`)
- [ ] Obtain the release Android signing keystore SHA-256 certificate fingerprint.
- [ ] Host valid `application/json` at `https://tijum.com/.well-known/assetlinks.json` authorizing TIJUM's Android package ID (`apps/mobile/app.json`) for path prefix `/identity-verification`.
- [ ] Verify Android Asset Links Digital Asset Links check passes cleanly.

## 10. iOS Universal Links (`/.well-known/apple-app-site-association`)
- [ ] Confirm TIJUM's Apple Team ID and iOS Bundle Identifier match `associatedDomains: ["applinks:tijum.com"]` in `apps/mobile/app.json`.
- [ ] Host extensionless JSON `https://tijum.com/.well-known/apple-app-site-association` (Content-Type `application/json`) mapping `/identity-verification*`.

## 11. EAS Physical Device Testing
- [ ] Build Android APK/AAB and iOS IPA development/preview clients via Expo Application Services (EAS).
- [ ] Test end-to-end KYC initiation on real Android and iOS devices:
  - `Linking.openURL` opens Chrome Custom Tabs / Safari View Controller -> hosted DigiLocker flow -> redirects back via `tijum://kyc/callback` or App Link/Universal Link to `/(customer)/profile/kyc?callback=1`, refreshing authoritative status from `/api/v1/customer/kyc/status`.
  - Test session cancellation, `session_expired` state recovery, and `kyc_verification_appeal` support submission on device.

## 12. Production Activation & Rollback Procedure
- [ ] **Phase A (Dark Deploy):** Keep all 4 default flags false (`CUSTOMER_KYC_ENABLED=false`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`, `CUSTOMER_KYC_PROVIDER=disabled`, `CUSTOMER_KYC_TEST_MODE=false`) while running migrations and verifying queue/scheduler health.
- [ ] **Phase B (Voluntary Opt-In):** Set `CUSTOMER_KYC_ENABLED=true`, `CUSTOMER_KYC_PROVIDER=decentro`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false` (with valid production `CUSTOMER_KYC_HMAC_KEY` and Decentro secrets) so customers can verify voluntarily without blocking bookings.
- [ ] **Phase C (Enforced Booking Gate — Only After Alternative ID Readiness):** Enable `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=true` and set `CUSTOMER_KYC_ENFORCEMENT_EFFECTIVE_AT` timestamp (preserving grace for pre-enforcement bookings via `CUSTOMER_KYC_LEGACY_GRACE_ENABLED=true`).
- [ ] **Immediate Rollback:** Set `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false` (or `CUSTOMER_KYC_ENABLED=false` + `CUSTOMER_KYC_PROVIDER=disabled`), clear config cache (`php artisan config:clear`), and existing checkout/payment/refund/support workflows immediately resume normal un-gated operation without data loss.
