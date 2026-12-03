# 01 — Domain Architecture & State Machine (CG-01)

## 1. Domain Design Principles
Customer Digital KYC is isolated cleanly inside `App\Services\Kyc\*`, backed by enums in `App\Enums\*` and models in `App\Models\*`. Neither `users`, `owners`, `admins`, nor `Property -> PropertyRoomType -> PhysicalRoom` schemas are overloaded.

## 2. Canonical Backed Enums
- **`App\Enums\CustomerKycStatus`** (10 canonical states):
  - Non-terminal active states: `not_started`, `initiated`, `in_progress`, `pending_verification`, `manual_review`
  - Active valid state: `verified`
  - Terminal / non-valid states: `failed`, `expired`, `cancelled`, `revoked`
- **`App\Enums\CustomerKycMethod`**:
  - `digilocker` (issuer-backed digital verification)
  - `provider_hosted` (issuer/hosted flow)
  - `alternative_manual_review` (TIJUM trust-team assisted verification)
- **`App\Enums\CustomerKycDocumentType`**:
  - `aadhaar`, `driving_licence`, `voter_id`, `indian_passport`, `foreign_passport`

## 3. State Transition Rules
Managed transactionally under `DB::transaction(..., 3)` with `lockForUpdate()` in `CustomerKycOrchestrator`:

```
not_started / failed / expired / cancelled / revoked
   ├─► initiated (digital session created locally)
   │      ├─► in_progress (hosted provider URL issued)
   │      │      ├─► pending_verification (callback returned awaiting webhook/poll)
   │      │      ├─► verified (signed callback / HMAC webhook / manual approval)
   │      │      ├─► failed (provider rejection / error)
   │      │      ├─► expired (session TTL elapsed via scheduler or access)
   │      │      └─► cancelled (customer cancelled or superseded by new selection)
   └─► manual_review (customer opted into assisted alternative method)
          ├─► verified (authorized admin evidence-backed approval)
          └─► failed (admin rejection)

verified
   ├─► verified (reverification_required = true on legal-name change or admin request; effectiveStatus returns PendingVerification)
   ├─► expired (validity window elapsed via MaintainCustomerKycCommand)
   └─► revoked (admin revocation or customer consent withdrawal)
```

## 4. State Protection Invariants
- **No Downgrade Over Valid Record:** `CustomerKycOrchestrator::applyLockedOutcome()` refuses to overwrite an already-valid `verified` verification record when a stale failed/cancelled attempt closes out of order.
- **No Unrevoking via Webhook:** Late arriving provider webhooks (`handleWebhook`) are recorded and marked `ignored_revoked` if the record has already been administratively or consent revoked.
- **Strict Effective Status Evaluation:** `CustomerKycEligibilityService::effectiveStatus()` treats a `verified` database row with `revoked_at !== null` as `revoked`, `reverification_required === true` as `pending_verification`, and past `expires_at` as `expired` immediately — even prior to the 10-minute scheduler run.
