# 03 — KYC Provider Integration Architecture (CG-01)

## 1. Provider-Independent Contract
All verification providers implement `App\Services\Kyc\Contracts\IdentityVerificationProvider`:
- `identifier(): string`, `displayName(): string`
- `isAvailable(): bool`, `isTestOnly(): bool`
- `supportedMethods(): list<CustomerKycMethod>`, `supportedDocuments(CustomerKycMethod): list<CustomerKycDocumentType>`
- `createVerificationSession(VerificationSessionRequest): VerificationSessionResult`
- `getVerificationStatus(CustomerVerificationAttempt): VerificationOutcomeResult`
- `verifyCallback(Request, CustomerVerificationAttempt): VerificationOutcomeResult`
- `verifyWebhook(Request): VerifiedWebhookPayload`
- `cancelVerificationSession(CustomerVerificationAttempt): void`

## 2. Registered Implementations
1. **`DisabledIdentityVerificationProvider`** (`provider = disabled`):
   - Default safe state in `.env.example` and tests.
   - `isAvailable()` returns `false`; advertises zero digital methods so UI never displays non-functional DigiLocker buttons.
2. **`DecentroDigiLockerProvider`** (`provider = decentro` / `decentro_digilocker`):
   - Connects to Decentro DigiLocker UIStream API (`POST {base_url}/v2/kyc/workflows/uistream`) with `client_id`, `client_secret`, and `module_secret` headers, explicit `consent: true`, `uistream: "DIGILOCKER"`, `redirect_url` containing signed random `state`, and `callback_url` pointing to `route('kyc.webhook', ['provider' => 'decentro_digilocker'])`.
   - Implements retry-with-backoff (`retry(2, 200)`) and maps 429/5xx/connection failures cleanly into `ProviderUnavailableException` (API HTTP `503` `KYC_PROVIDER_UNAVAILABLE`).
   - Verifies webhooks via constant-time `hash_equals` HMAC-SHA256 (`X-Decentro-Signature`) using `webhook_secret`.
   - **Never trusts callback redirect query strings** (`?status=success`) — browser callbacks validate cryptographic `state` only and defer authoritative status changes to server-side webhooks or manual status polling.
3. **`SandboxTestIdentityVerificationProvider`** (`provider = sandbox`):
   - Strictly blocked when `app()->isProduction()` is true (`InvalidProviderConfigurationException`) AND requires `CUSTOMER_KYC_TEST_MODE=true`.
   - Requires HMAC-SHA256 signatures on both callback outcome overrides (`X-Sandbox-Kyc-Signature` / `sig`) and webhook payloads to prevent client-side spoofing even in staging/testing.

## 3. Alternative Operational Verification Method
`IdentityVerificationProviderManager::availableCatalog()` exposes `alternative_manual_review` (when `manual_review_enabled = true`) supporting Driving Licence, Voter ID, Indian Passport, and Foreign Passport so Aadhaar is never the sole option, and non-Aadhaar/international guests always have a legitimate trust-team fallback path.
