# 19 — Final Acceptance Checklist (CG-01 Final Acceptance)

Distinguishes **Internal Implementation Acceptance** (completed & verified locally) from **External Live Provider & Release Verification** (blocked on external commercial, regulatory, and release signing dependencies).

---

## 1. Internal Implementation Acceptance (COMPLETE & VERIFIED)

### A. Automated Verification Results (Post-Final Edits)
| Check | Scope | Result |
|---|---|---|
| **Targeted KYC & 5 Remediated Legacy Suites** | `CustomerKycTest`, `CompleteNotificationAuditAndIntegrationTest`, `CustomerSupportTicketApiTest`, `MarketplaceOperationsTest`, `WishlistAndDiscoveryFeaturesTest`, `AdminProvisioningTest` | **45/45 PASSED (1,856 assertions, 0 failures)** |
| **Permanent Tracked CI Suite (SQLite `:memory:`)** | 72 tracked test files (`67` + `5` newly adopted) via `scratch/phpunit.ci.xml` | **498 tests: 466 passed, 32 MySQL-skipped, 5,248 assertions, 0 failures** |
| **MySQL 8.0.46 Isolated Concurrency Suite** | `phpunit.mysql.xml.dist --fail-on-skipped` on isolated `tijum_test` (8 concurrency files including `MySqlCustomerKycConcurrencyTest` & `MySqlInstantBookingConcurrencyTest`) | **32/32 PASSED, 0 skipped, 0 failures, 185 assertions** (100% coverage of all SQLite-skipped concurrency tests) |
| **Static Analysis (`phpstan analyse --no-progress`)** | Full PHP codebase | **PASSED — 0 errors** |
| **Code Formatting (`composer run lint:check` / Pint)** | Full PHP codebase | **PASSED** |
| **Composer Security Audit (`composer audit --no-interaction`)** | All Composer packages (`laravel/framework` `v13.45.0`, `symfony/*` `v8.2.0`, `web-auth/webauthn-lib` `5.3.17`) | **PASSED — 0 advisories** |
| **Web Build & Type Checks** | `wayfinder:generate`, `vp lint resources/js` (334 files), `tsc --noEmit`, `vp build` (2,720 modules) | **PASSED — 0 errors, 0 warnings** |
| **Mobile Checks (`apps/mobile`)** | `npm run lint`, `tsc --noEmit`, `npm test` (216 tests / 85 suites), `expo install --check`, `expo-doctor` (20/20) | **PASSED — 0 errors** |
| **Core Regression Integrity** | Bookings, instant reservations, payments, refunds, partner settlements, financial ledger, relocation/protection, recovery codes, notifications | **All verified intact with zero unresolved regressions** |

### B. Alternative Document Honesty & Privacy Hardening
- Removed unverified `indian_passport` from `config('tijum.customer_kyc.providers.decentro')` and removed `VOTER`/`PASSP` from `DecentroDigiLockerProvider` (`DRVLC`/`DL` and `ADHAR`/`AADHAAR` only).
- `AlternativeManualReview` cleanly covers non-Aadhaar assisted review (`DrivingLicence`, `VoterId`, `IndianPassport`, `ForeignPassport`) via admin evidence-backed workflow — distinct from customer support appeal tickets (`kyc_verification_appeal`).
- `aadhaar:{last4}:{evidence}` enforces `CustomerKycMaskingService::sanitizeEvidenceReference()`, rejecting raw 12-digit Aadhaar strings (returns `null`); `AdminApproveManualKycRequest` rejects 12-digit Aadhaar sequences in `evidence_reference` and `reason`.
- Expandable PII scrubbing across all 5 tables verified by `CustomerKycTest::test_privacy_retention_evidence_guard_audit_minimization_and_production_sandbox_isolation()`:
  1. `customer_identity_verifications`: encrypted verified name, `XXXX-XXXX-last4` mask, dedicated-HMAC `identifier_hash`, wiped upon `withdrawConsent()` or past `retention_days` when non-valid.
  2. `customer_verification_attempts`: terminal attempts clear `hosted_url_encrypted`, `callback_state_hash`, `return_url` on outcome, consent withdrawal, and scheduler maintenance (`tijum:kyc:maintain`).
  3. `customer_kyc_consents`: old withdrawn or non-valid consent rows past `retention_days` clear `ip_address` and `user_agent`.
  4. `customer_kyc_webhook_events`: `SENSITIVE_KEYS` strips PII (`name`, `email`, `phone`, `aadhaar`, `dob`, `address`, etc.); scrubbed on account deletion (`handleAccountDeletion()`) and consent withdrawal (`withdrawConsent()`); purged past `retention_days`.
  5. `customer_kyc_events`: append-only (`LogicException` on update/delete), omits customer `actor_name`, redacts reason text, and restricts outcome metadata to allowlisted operational fields (`attempt_reference`, `stage`, `document_fetch`, `match_score`, `match_reason`).

### C. Production Safety, Feature Flags & Deployment Audit
- Production environment strictly forbids synthetic verification: `IdentityVerificationProviderManager::provider('sandbox')` throws `InvalidProviderConfigurationException`, and `SandboxTestIdentityVerificationProvider::isAvailable()` always returns `false` when `app()->isProduction()` regardless of `CUSTOMER_KYC_TEST_MODE`.
- Safe defaults preserved in `.env.example`, `phpunit.xml`, and `phpunit.mysql.xml.dist`:
  - `CUSTOMER_KYC_ENABLED=false`
  - `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`
  - `CUSTOMER_KYC_PROVIDER=disabled`
  - `CUSTOMER_KYC_TEST_MODE=false`
- **Deployment Automation Audit:** Only `.github/workflows/tests.yml` (backend CI, MySQL concurrency CI, and mobile CI) and `.github/dependabot.yml` exist in the repository; no GitHub Actions deployment workflow or Forge/Vapor/Docker auto-deploy configuration exists in git. External PaaS webhooks (e.g., Laravel Cloud / server git hooks) cannot be observed from local source control and must be confirmed by the operator before pushing `main`.
- **Single Main Branch:** Active branch is `* main` (ahead of `origin/main` cleanly; zero additional branches created, not pushed or deployed).

---

## 2. Live Provider Verification & External Dependencies (EXTERNAL BLOCKERS)

Live third-party verification has **not** occurred because commercial/regulatory/release prerequisites reside outside the repository (detailed in [`20_EXTERNAL_ACTIVATION_AND_ONBOARDING_CHECKLIST.md`](20_EXTERNAL_ACTIVATION_AND_ONBOARDING_CHECKLIST.md)):
1. Decentro commercial contract, staging/production tenant credentials, and live DigiLocker UIStream handshake & webhook delivery verification.
2. UIDAI OVSE / DigiLocker Requester registration and legal privacy notice approval prior to enabling Aadhaar or mandatory production KYC (`CUSTOMER_KYC_REQUIRED_FOR_BOOKING` must remain `false` until viable non-Aadhaar verification flows are live-certified).
3. Hosting release `/.well-known/assetlinks.json` (Android keystore SHA-256) and `/.well-known/apple-app-site-association` (Apple Team ID) plus EAS physical device round-trip testing.
4. Explicit operator authorization before pushing `main` to `origin/main` or enabling runtime feature flags.
