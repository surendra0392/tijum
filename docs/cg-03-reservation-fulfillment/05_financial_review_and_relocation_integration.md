# CG-03 — Financial Settlement, Review & Relocation Integration

## 1. Partner Settlement Reconciliation

CG-03 aligns settlement eligibility and batch safety across all three settlement pipeline components:

1. **Eligibility Query (`App\Services\Financial\SettlementCalculationService`):**
   - Excludes reservations where `fulfillment_status` is `checked_in`, `no_show`, or `review_required`, or where `checked_in_at !== null && checked_out_at === null` (`Reservation::isCheckedInPendingCheckOut()`). Currently checked-in stays with overdue checkout are held cleanly out of payout batches until checkout is recorded (`confirmCheckOut` or admin `override_check_out`), with zero indefinite unexplained payout holds.
   - Documented administrative resolution paths clear holds predictably:
     - Checked-in overdue checkout -> owner `confirmCheckOut` or admin `override_check_out` restores eligibility.
     - `no_show` -> admin `overturn_no_show` restores `awaiting_arrival` (and check-in/check-out progression), or admin `confirm_no_show` concludes no-show verification alongside customer refund/protection workflows.
     - `review_required` -> admin `clear_review_required` restores underlying `checked_out` / `checked_in` / `no_show` state.
   - Continues admitting:
     - Explicitly `checked_out` stays past `scheduled checkout + 24h`, and
     - **Legacy unrecorded stays (`fulfillment_status === null && checked_in_at === null && checked_out_at === null`)** past `scheduled checkout + 24h`, ensuring zero regression for historical completed bookings created prior to CG-03.
   - Continues existing exclusion of open `CustomerProtectionCase` records and active relocations; introduces zero new customer penalties or payment forfeiture.

2. **Approval & Transfer Release Guards (`ApprovePartnerSettlement`, `ReleasePartnerSettlement`):**
   - Before approving a batch or dispatching a Razorpay Route transfer, re-verifies every `PartnerSettlementItem`'s reservation cannot carry `isCheckedInPendingCheckOut()`, `isNoShow()`, or `isFulfillmentReviewRequired()`.
   - Raises `ValidationException` blocking fund release if any item is still checked in without checkout, entered a no-show state, or entered a fulfillment review hold after batch creation.

3. **Checkout Reversal Financial Lock (`ReservationFulfillmentService`):**
   - `adminCorrectFulfillment` blocks `reverse_check_in`, `reverse_check_out`, `confirm_no_show`, and `overturn_no_show` inside the locked transaction whenever `PartnerSettlementItem` links the reservation to a non-cancelled/non-failed `PartnerSettlement` batch.

## 2. Verified Review Eligibility & Customer Rights Continuity

- **Verified Reviews (`App\Services\Reviews\ReviewEligibilityService`):**
  - Reviews remain permitted when a stay is completed/past checkout and any reported no-show is **not yet admin-confirmed** (`no_show_confirmed_at === null`).
  - Reviews are blocked **only** when an administrator confirms no-show (`fulfillment_status === NoShow && no_show_confirmed_at !== null`).
- **Post-Attendance & No-Show Customer Rights:**
  - Disabling ordinary self-cancellation (`can_cancel = false`) after check-in, check-out, or no-show does **not** restrict customer grievance/assistance rights: customers retain full Web + API v1 access to `refund_request`, `fulfillment_dispute` (including early departure and no-show disputes), `food_not_provided`, property/room mismatch protection cases, general support tickets (`support.tickets.store`), and relocation decisions (`ProcessRelocationDecision`).

## 3. Cancellation Mutual Exclusion (`ReservationPolicy`, `ReservationLifecycle`, `ReservationData`, `ReservationResource`)

- Customer and Owner cancellations (`cancelByUser`, `cancelByOwner`, `ReservationLifecycle::cancel`) return `false` / throw `ValidationException` whenever `checked_in_at !== null`, `checked_out_at !== null`, or `isNoShow()`.
- `ReservationData::capabilities()` and `ReservationResource` expose `can_cancel = false` accurately across Inertia Web and JSON API v1.
