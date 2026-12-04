# CG-03 — Financial Settlement, Review & Relocation Integration

## 1. Partner Settlement Reconciliation

CG-03 aligns settlement eligibility and batch safety across all three settlement pipeline components:

1. **Eligibility Query (`App\Services\Financial\SettlementCalculationService`):**
   - Excludes reservations where `fulfillment_status` is `no_show` or `review_required`.
   - Continues admitting:
     - Explicitly `checked_out` stays after hold rules,
     - `checked_in` stays that have passed `scheduled checkout + 24h`, and
     - **Legacy unrecorded stays (`fulfillment_status === null`)** past `scheduled checkout + 24h`, ensuring zero regression for historical completed bookings created prior to CG-03.
   - Continues existing exclusion of open `CustomerProtectionCase` records and active relocations.

2. **Approval & Transfer Release Guards (`ApprovePartnerSettlement`, `ReleasePartnerSettlement`):**
   - Before approving a batch or dispatching a Razorpay Route transfer, re-verifies every `PartnerSettlementItem`'s reservation cannot carry `ReservationFulfillmentStatus::NoShow` or `ReservationFulfillmentStatus::ReviewRequired`.
   - Raises `ValidationException` blocking fund release if any item entered a no-show or fulfillment review state after batch creation.

3. **Checkout Reversal Financial Lock (`ReservationFulfillmentService`):**
   - `adminCorrectFulfillment(..., 'reverse_check_out', ...)` checks `PartnerSettlementItem` joined with non-cancelled `PartnerSettlement` rows inside the locked transaction and refuses checkout reversal once payout creation/processing has begun.

## 2. Verified Review Eligibility Policy (`App\Services\Reviews\ReviewEligibilityService`)

- Reviews remain **permitted** when:
  - A stay is completed/past checkout (`checked_out_at !== null` or past `scheduledCheckOutAt`), **and**
  - Any reported no-show is **not yet admin-confirmed** (`no_show_confirmed_at === null`), so guests involved in an unresolved host no-show dispute retain their ability to review unless closed via open complaint rules.
- Reviews are **blocked ONLY when an administrator confirms no-show** (`fulfillment_status === NoShow && no_show_confirmed_at !== null`).

## 3. Cancellation Mutual Exclusion (`ReservationPolicy`, `ReservationLifecycle`, `ReservationData`, `ReservationResource`)

- Customer and Owner cancellations (`cancelByUser`, `cancelByOwner`, `ReservationLifecycle::cancel`) return `false` / throw `ValidationException` whenever `checked_in_at !== null`, `checked_out_at !== null`, or `isNoShow()`.
- `ReservationData::capabilities()` and `ReservationResource` expose `can_cancel = false` accurately across Inertia Web and JSON API v1.
