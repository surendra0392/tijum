# 05 — Privacy, Consent & Data Minimization (CG-01)

## 1. Privacy & Data Minimization Controls
TIJUM applies strict data minimization to customer identity verification attributes:
- **No Raw Document Storage:** Raw Aadhaar numbers, full document numbers, XML bundles, document photos, dates of birth, full addresses, and biometrics are **never** stored on TIJUM databases.
- **Masking & Keyed Digests:** `CustomerKycMaskingService` reduces document numbers strictly to `XXXX-1234` (`maskIdentifier()`) and stores only an `app.key`-keyed HMAC-SHA256 hash (`hashIdentifier()`) for duplicate/audit correlation without exposing raw identifiers.
- **Encryption at Rest & Model Hidden Attributes:** `verified_name_encrypted` and `hosted_url_encrypted` use Laravel `encrypted` casts and are listed in `#[Hidden(...)]` alongside `identifier_hash` and `callback_state_hash` so model serialization cannot accidentally expose sensitive values.
- **Recursive Log & Webhook Redaction:** `CustomerKycMaskingService::sanitizeArray()` strips all keys matching sensitive terms (`aadhaar`, `uid`, `vid`, `otp`, `biometric`, `xml`, `client_secret`, `token`, `dob`, `address`, `document_number`, `photo`) and `redactText()` masks 12-digit Aadhaar-like sequences (`\b\d{4}[\s\-]?\d{4}[\s\-]?\d{4}\b`) before database or log persistence.

## 2. Explicit Informed Consent
- Initiation requests require explicit un-pre-checked acceptance (`consent_accepted: true`).
- Each attempt logs an immutable record in `customer_kyc_consents` with `purpose`, `consent_version`, `privacy_notice_version`, selected document/method, timestamp, client IP, and User-Agent.
- **Consent Withdrawal:** Customers can withdraw KYC consent anytime via Web (`POST /customer/kyc/consent/withdraw`) or API (`POST /api/v1/customer/kyc/consent/withdraw`) with a stated reason. Withdrawal marks consents `withdrawn_at`, transitions verification to `revoked`, nullifies `verified_name_encrypted`, `masked_identifier`, `identifier_hash`, and `evidence_reference`, and records an immutable audit event — without impacting existing reservations, refunds, or support cases.

## 3. Re-Verification on Legal Name Change
Modifying account name via Web (`ProfileController`) or Mobile API (`CustomerProfileController`) invokes `CustomerKycOrchestrator::handleProfileIdentityChange()`, marking active verified records `reverification_required = true` and dispatching a `kyc.reverification_requested` notification.

## 4. Accompanying Guest Distinction
All customer, owner, and admin screens explicitly note that digital KYC applies solely to the primary booking account holder and does not verify accompanying guests or replace statutory front-desk check-in ID checks.
