# CG-08: Security, Authorization, and Abuse Prevention

**Document:** `docs/cg-08-stay-extension-modification/10_SECURITY_AUTHORIZATION_AND_ABUSE_PREVENTION.md`

---

## 1. Authentication, Ownership & Cross-Actor Isolation

- **Customer Web Routes (`/reservations/{reservation}/extensions*`):** Protected by `web`, `auth`, `verified`, plus controller-level ownership checks (`$reservation->user_id === $user->id` and `$extension->reservation_id === $reservation->id` + `$extension->user_id === $user->id`), returning `403 Forbidden` or `404` on cross-customer access or mismatched reservation-extension pairs.
- **Mobile API v1 Routes (`/api/v1/customer/reservations/{reference}/extensions*`):** Protected by `auth:sanctum`, `ability:role:customer`, `EnsureApiTokenIsActive`, `throttle:*`, plus explicit user ownership verification (`CustomerStayExtensionController` + `StayExtensionEligibilityService`).
- **Partner & Admin Boundaries:**
  - Partners (`Owner` guard / `role:owner` Sanctum tokens) can view extended dates and extension rows (`OwnerReservationController`, `OwnerFrontDeskController`), **cannot** invoke customer extension endpoints, and have **zero** approve/reject extension controls.
  - Admin audit views (`/admin/reservations/*`, `/admin/payments/*`) remain strictly gated behind `admin` guard + mandatory enrolled TOTP two-factor authentication (`EnsureAdminTwoFactorVerified`) + RBAC permissions.

---

## 2. Server-Side Authoritative Quote & Tamper Resistance

- **`StoreStayExtensionRequest`:** Validates only package selector (`duration_type` in `daily`, `weekly`, `monthly`), optional UUID `submission_token`, optional client sanity fields (`expected_total_amount_minor`, `quote_hash`). Client-supplied dates, nights, room IDs, or rates are **never** trusted.
- **HMAC Quote Integrity (`StayExtensionQuoteService::buildQuoteHash()`):** Signs exact `reservationId | previousCheckoutDate | durationType | newCheckoutDate | unitRateMinor | totalAmountMinor | foodFlags` using `hash_hmac('sha256', ..., config('app.key'))` and compares via constant-time `hash_equals()`.
- **Locked Re-Quoting Inside Transaction:** `CreateStayExtension::execute()` acquires `Property -> PropertyRoomType -> Reservation -> PropertyRoom (ASC)` row locks, re-evaluates eligibility + pricing + room availability, and fails closed (`422`) on stale or tampered prices.

---

## 3. Idempotency, Rate Limiting & Duplicate Hold Prevention

- **Submission Idempotency:** Unique index `reservation_extensions.submission_token` ensures network retries return the existing `ReservationExtension` rather than creating duplicate holds.
- **Single Concurrent Hold Guarantee:** `StayExtensionEligibilityService` + locked `CreateStayExtension` permit at most **1 active non-expired `awaiting_payment` extension hold** per reservation (`test_c2` verified under MySQL 8 concurrency).
- **Gateway Order Reuse & Transaction Safety:** `InitiateExtensionPaymentOrder` enforces `DB::transactionLevel() === 0`, claims a `temp_` row cleanly, and reuses active created Razorpay orders instead of minting duplicate gateway orders.

---

## 4. Confidentiality & PII Hygiene

- **Zero Physical Room Leakage to Customers:** `ReservationData` and `ReservationResource` strip `allocated_room_snapshot` and room-number details from customer-facing payloads (`TIJ-QA-EXT01` & `TIJ-QA-EXT02` verified via live Browser QA and `Cg08StayExtensionWorkflowTest`: room numbers absent from customer HTML/Inertia props and API JSON).
- **Cross-Guest Conflict Privacy:** When Monthly `+30d` is blocked on Room `101` due to `TIJ-QA-BLOCK`, quotes and API errors report only customer-safe unavailability copy without revealing conflicting reservation IDs, room numbers, or other guests' names/phones.
- **CG-01 Hold Intact:** All four `CUSTOMER_KYC_*` flags remain `false` / `disabled` across `.env.example`, `phpunit.xml`, and `phpunit.mysql.xml.dist`.
