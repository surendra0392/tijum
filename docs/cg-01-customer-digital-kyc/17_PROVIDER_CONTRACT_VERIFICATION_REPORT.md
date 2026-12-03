# 17 — Provider Contract Verification Report (Decentro Indian DigiLocker UIStream & UIDAI OVSE)

**Target Implementation:** `App\Services\Kyc\Providers\DecentroDigiLockerProvider`, `config/tijum.php`, `CustomerKycMaskingService`, `CustomerKycOrchestrator`.

---

## 1. Authoritative Official Sources Consulted

- Decentro Webhook HMAC Verification Documentation (`X-Signature`, Base64-encoded HMAC-SHA256 over exact raw HTTP body).
- Decentro KYC & Onboarding Workflows — DigiLocker UIStreams (`v2/kyc/workflows/uistream`, `uistream` identifiers, `redirect_url`, `callback_url`, `documents[]` per-document `fetchStatus`, `isTerminal`, `consentGiven`, `responseKey`, `callback_transaction_id`, `initialDecentroTxnId`).
- UIDAI OVSE (Offline Verification Seeking Entity) compliance guidance (`ovse.uidai.gov.in`): mandatory explicit customer consent, 8-digit Aadhaar masking (`XXXX-XXXX-last4`), strict prohibition on raw Aadhaar storage, and non-discriminatory acceptance of alternative documents (`AlternativeManualReview` fallback).

---

## 2. Verified Decentro UIStream Contract Elements

| Contract Area | Verified Implementation Detail | Verification Status |
|---|---|---|
| **Base URLs** | Staging `https://in.staging.decentro.tech`, Production `https://in.decentro.tech` | Verified in `config/tijum.php` & `.env.example` |
| **Endpoint & Method** | `POST {base_url}/v2/kyc/workflows/uistream` | Verified in `DecentroDigiLockerProvider.php` & mocked tests |
| **Auth Headers** | `client_id`, `client_secret`, `module_secret` (`Content-Type: application/json`, `Accept: application/json`) | Verified via `Http::assertSent()` in `CustomerKycTest` |
| **Request Payload** | `reference_id`, `consent: true`, `purpose`, `uistream` mapped via `config('tijum.customer_kyc.providers.decentro.uistream_map')` (`aadhaar -> DIGILOCKER_AADHAAR`, default `DIGILOCKER`), `redirect_url` (with `state`), `callback_url` (`kyc.webhook`), `additional_data` | Verified via `CustomerKycTest` |
| **Webhook Signature Header & Encoding** | `X-Signature` containing Base64-encoded `hash_hmac('sha256', $rawBody, $webhookSecret, true)` over exact `$request->getContent()` (Hex-signed payloads are rejected with `403` when `webhook_signature_encoding=base64`) | Verified via `CustomerKycTest` |
| **Event Replay / Deduplication ID** | Prefers `callback_transaction_id`, falling back to `eventId`, `{decentroTxnId}:{stage}`, or SHA-256 of raw body; stored in unique-indexed `customer_kyc_webhook_events(provider, provider_event_id)` | Verified via `CustomerKycTest` & `MySqlCustomerKycConcurrencyTest` |
| **Terminal / Consent / Per-Document Inspection** | Inspects `consentGiven === false` -> `Cancelled` (`CONSENT_DENIED`), `isTerminal === false` -> `PendingVerification`, `responseKey` errors -> `Failed`, and `documents[]` (`docType`: strictly verified codes `ADHAR`, `AADHAAR` -> Aadhaar; `DRVLC`, `DL` -> Driving Licence; + `fetchStatus === 'SUCCESS'`). Unverified codes (`VOTER`, `PASSP`) were removed from `DecentroDigiLockerProvider`. Missing/failed document inside `documents[]` fails cleanly with `PARTIAL_DOCUMENT_RETRIEVAL`. | Verified via `CustomerKycTest` |
| **Incomplete Evidence Guard** | Verified outcome lacking `verifiedName` or both `rawOrPartialIdentifier` and `sessionId` transitions safely to `ManualReview` (`INCOMPLETE_PROVIDER_EVIDENCE`) rather than auto-verifying. | Verified in `DecentroDigiLockerProvider.php` |
| **Browser Callback Handling** | `verifyCallback()` validates `callback_state_hash` (including rotated `hmac_previous_keys`) and NEVER trusts redirect query parameters as identity evidence — final verification waits for HMAC webhook or trusted backend poll. | Verified via `CustomerKycTest` |

---

## 3. Alternative Identity Verification Audit Matrix

TIJUM does **not** invent unverified DigiLocker document codes and does **not** treat customer support appeal tickets (`kyc_verification_appeal`) or generic un-evidenced manual notes as completed identity verification.

| Document Type | Digital DigiLocker Path (`DecentroDigiLockerProvider`) | Alternative Assisted Review (`AlternativeManualReview`) | Operational & Contractual Reality |
|---|---|---|---|
| **Aadhaar (`aadhaar`)** | Mapped to `DIGILOCKER_AADHAAR` (`ADHAR` / `AADHAAR`) | Deliberately excluded (`availableCatalog()` omits Aadhaar from `AlternativeManualReview` to avoid offline Aadhaar card retention risk) | Requires Decentro tenant activation **and** UIDAI OVSE registration before production enablement. |
| **Driving Licence (`driving_licence`)** | Mapped to `DIGILOCKER` (`DRVLC` / `DL`) when Decentro tenant is enabled | Supported via admin evidence-backed approval (`AdminApproveManualKycRequest` requiring verified name, sanitized `evidence_reference`, reason) | Viable digital non-Aadhaar method once Decentro `DRVLC` UIStream is verified on staging; assisted review works operationally today when enabled. |
| **Voter ID (`voter_id`)** | **Not mapped digitally** (`VOTER` removed — unverified against contracted Decentro tenant) | Supported via admin evidence-backed assisted review (`AlternativeManualReview`) | Operational only via Trust & Safety staff manual review (`customer_kyc.review`); digital automation requires vendor contract confirmation. |
| **Indian Passport (`indian_passport`)** | **Not mapped digitally** (`indian_passport` / `PASSP` removed from Decentro config & `$docMap`) | Supported via admin evidence-backed assisted review (`AlternativeManualReview`) | Operational via Trust & Safety staff manual review; digital DigiLocker passport code not claimed without vendor verification. |
| **Foreign Passport (`foreign_passport`)** | **Not supported** digitally (Indian DigiLocker does not issue foreign passports) | Supported via admin evidence-backed assisted review (`AlternativeManualReview`, subject to stay/Form C check-in compliance) | Mandatory production KYC (`CUSTOMER_KYC_REQUIRED_FOR_BOOKING`) **must remain `false`** until a viable non-Aadhaar digital verification flow and alternative-review SLA are approved. |

---

## 4. Mobile Deep Link & `.well-known` Reconciliation

- Mobile `apps/mobile/app.json` configures `scheme: "tijum"`, iOS `associatedDomains: ["applinks:tijum.com"]`, and Android App Links `pathPrefix: "/identity-verification"`.
- Checked `public/.well-known` on disk: **no `assetlinks.json` or `apple-app-site-association` exists in `public/.well-known`** (only `.well-known/passkey-endpoints` route exists in `routes/settings.php`).
- Mobile client safely handles both custom URL scheme (`tijum://kyc/callback`) and HTTPS callback URLs (`https://tijum.com/identity-verification/*/callback`) via `resolveDeepLinkPath()`, stripping untrusted query params (`apps/mobile/__tests__/customerKyc.test.ts`).

---

## 5. Remaining External Dependencies (Not Mockable Locally)

1. Live Decentro commercial credentials (`DECENTRO_CLIENT_ID`, `DECENTRO_CLIENT_SECRET`, `DECENTRO_MODULE_SECRET`, `DECENTRO_WEBHOOK_SECRET`) and live staging/production handshake (`https://staging.tijum.com/webhooks/identity-verification/decentro_digilocker`).
2. Signed commercial SLA & exact production UIStream stream codes (`DIGILOCKER`, `DIGILOCKER_AADHAAR`, etc.) enabled on TIJUM's contracted Decentro tenant.
3. UIDAI OVSE / DigiLocker Requester registration (`ovse.uidai.gov.in`) prior to enabling `aadhaar` in production.
4. Hosting signed Android `/.well-known/assetlinks.json` (with release APK SHA-256 certificate digest) and iOS `/.well-known/apple-app-site-association` (with Apple Team ID & Bundle ID) at `https://tijum.com` before relying on Universal Links / App Links on mobile release builds.
