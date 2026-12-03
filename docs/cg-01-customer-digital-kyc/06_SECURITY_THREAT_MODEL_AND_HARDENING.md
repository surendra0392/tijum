# 06 — Security Threat Model & Hardening (CG-01)

## 1. Threat Matrix & Defenses

| Threat Vector | Mitigation Implemented | Verification Coverage |
|---|---|---|
| **Spoofed Callback Query Strings** (`?outcome=verified`) | `DecentroDigiLockerProvider` ignores query status entirely; `SandboxTestIdentityVerificationProvider` rejects unsigned/invalid HMAC-SHA256 `sig`; state token stored hashed (`hashCallbackState`). | Verified in `CustomerKycTest` & live Chrome QA |
| **Forged / Replay Webhooks** | Webhook endpoints exempt from CSRF only under HMAC verification (`X-Decentro-Signature` / `X-Sandbox-Kyc-Signature`) with constant-time `hash_equals`; unique DB constraint `(provider, provider_event_id)` prevents replay. | Verified in `CustomerKycTest` & `MySqlCustomerKycConcurrencyTest` |
| **Out-of-Order / Downgrade Webhooks** | `applyLockedOutcome()` runs inside `DB::transaction` with `lockForUpdate()` and never overwrites valid `verified` or `revoked` states. | Verified in `CustomerKycTest` |
| **Bypassing UI Guards on Booking / Payment** | Authoritative server gate in `CreateReservation` & `InitiatePaymentOrder`; returns HTTP `422 CUSTOMER_KYC_REQUIRED`. | Verified in Web + API tests |
| **Cross-Customer IDOR** | Customer controllers scope attempts strictly by `user_id`; `CustomerIdentityVerificationPolicy` enforces ownership/admin permissions. | Verified in `CustomerKycTest` (404 cross-customer) |
| **Cross-Guard Privilege Escalation** | 3 guards strictly isolated (`web`, `owner`, `admin`); Sanctum `auth.customer` blocks owners from `/api/v1/customer/kyc/*`; `admin.role` + permission checks gate all admin KYC endpoints. | Verified in `CustomerKycTest` (403/302 guard checks) |
| **Sandbox Provider Enabled in Production** | `IdentityVerificationProviderManager::provider()` & `SandboxTestIdentityVerificationProvider::isAvailable()` throw `InvalidProviderConfigurationException` when `app()->isProduction()`. | Verified in `CustomerKycTest` |
| **Open Redirect via `return_url`** | `validateSafeReturnUrl()` & mobile `sanitiseReturnToRoute()` allow only relative single-slash internal paths matching customer booking/profile patterns. | Verified in `CustomerKycEligibilityService` & mobile `customerKyc.test.ts` |
| **HTTP Cache & Offline PWA Leakage** | Added `identity-verification/*` and `webhooks/identity-verification/*` to `NoStoreSensitiveResponses`; added `/identity-verification` to `SENSITIVE_PATH_PREFIXES` and bumped `public/sw.js` `CACHE_VERSION` (`2026-12-04-v4`). | Verified on disk |
| **PII Leakage in Logs, Metadata & Partner UI** | `CustomerKycMaskingService` scrubs sensitive keys & 12-digit numbers; `ownerSummary()` strips masked IDs, hashes, and encrypted names; `verified_name_encrypted` & `hosted_url_encrypted` encrypted at rest. | Verified in `CustomerKycTest` & Chrome QA |
| **Tampered KYC Audit Logs** | `CustomerKycEvent` model raises `LogicException` in `updating()` and `deleting()` hooks. | Verified in `CustomerKycTest` |
