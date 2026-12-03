# 02 — Database Schema & Retention Design (CG-01)

## 1. Forward-Only Migration
Migration: `database/migrations/2026_12_04_000100_create_customer_identity_verification_tables.php`.
Five purpose-built relational tables keep PII isolated from `users` and `reservations`:

### 1.1 `customer_identity_verifications`
- One authoritative verification record per customer (`user_id` FK unique -> `users.id`, `cascadeOnDelete`).
- Public identifier: `verification_reference` (`KYC-...`, unique).
- State fields: `provider`, `verification_method`, `document_type`, `status`, `verified_at`, `expires_at`, `reverification_required`, `reverification_reason`.
- Minimized encrypted / masked attributes:
  - `verified_name_encrypted` (Laravel `encrypted` cast)
  - `masked_identifier` (e.g., `XXXX-9012`, max 32 chars)
  - `identifier_hash` (64-char keyed HMAC-SHA256 digest using `app.key` — never reversible)
  - `issuer_name`, `evidence_reference`
- Governance fields: `reviewed_by_admin_id`, `reviewed_at`, `manual_review_notes`, `revoked_by_admin_id`, `revoked_at`, `revocation_reason`, `last_sanitized_error_code`, `last_sanitized_error_message`.

### 1.2 `customer_verification_attempts`
- Tracks every session (`attempt_reference` `KYCA-...` unique, `idempotency_key` unique, `callback_state_hash` 64-char HMAC digest unique).
- `hosted_url_encrypted` (Laravel `encrypted` cast, nulled out after session completion/expiry).
- `return_url` (validated safe relative path only), `status`, `sanitized_error_code`, `sanitized_error_message`, `retry_count`, `initiated_at`, `completed_at`, `expires_at`.

### 1.3 `customer_kyc_consents`
- Immutable consent ledger per submission (`purpose`, `consent_version`, `privacy_notice_version`, `document_type`, `verification_method`, `accepted`, `ip_address`, `user_agent`, `consented_at`).
- Withdrawal fields (`withdrawn_at`, `withdrawal_reason`) preserve consent auditability when customers withdraw consent.

### 1.4 `customer_kyc_webhook_events`
- Idempotent webhook deduplication ledger (`unique(['provider', 'provider_event_id'])`).
- Stores sanitized metadata JSON only (`CustomerKycMaskingService::sanitizeArray()`). Raw Aadhaar numbers, XML, tokens, biometrics, and secrets never reach this table.

### 1.5 `customer_kyc_events`
- Append-only audit trail (`verification_id`, `attempt_id`, `event_type`, `previous_status`, `new_status`, `actor_type`, `actor_id`, `actor_name`, `reason`, `metadata`, `created_at`).
- Enforced immutable at the Eloquent layer (`CustomerKycEvent::updating()` and `deleting()` throw `LogicException`).

## 2. Retention & Purge Policy
Implemented in `App\Console\Commands\MaintainCustomerKycCommand` (`tijum:kyc:maintain`, scheduled every 10 minutes via `routes/console.php`):
1. Expires overdue open sessions past `expires_at` and clears `hosted_url_encrypted`.
2. Transitions `verified` records past `expires_at` to `expired` with system audit event.
3. Scrubs `hosted_url_encrypted` on attempts completed more than 24 hours ago.
4. Prunes `customer_kyc_webhook_events` older than `config('tijum.customer_kyc.retention_days', 365)` days.
