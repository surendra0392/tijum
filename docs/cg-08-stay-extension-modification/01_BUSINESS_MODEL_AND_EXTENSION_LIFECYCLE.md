# CG-08: Business Model and Extension Lifecycle

**Document:** `docs/cg-08-stay-extension-modification/01_BUSINESS_MODEL_AND_EXTENSION_LIFECYCLE.md`
**Core Rule:** Instant, prepaid continuous accommodation without partner approval or arbitrary stay shortening.

---

## 1. Direct Booking Stay Extension Model

TIJUM treats an instant stay extension as a contiguous prepaid add-on to an existing confirmed booking sharing the exact same allocated room(s)/bed(s) from the booking's current `effectiveCheckoutDate()` through the selected package end date (`+1`, `+7`, or `+30` days), priced at current `PropertyRoomType` rates.

### Core Invariants
1. **`reservations.checkout_date` Is Immutable:** The original booked checkout date is never overwritten.
2. **`effective_checkout_date` Advances Only on Confirmed Extensions:** Computed and persisted monotonically via `ConfirmStayExtension::confirmPaid()` so `Reservation::effectiveCheckoutDate()` returns `effective_checkout_date ?? checkout_date`.
3. **Zero Partner Approval:** Confirmed payment triggers immediate extension confirmation (`ReservationExtensionStatus::Confirmed`), extending occupancy and sending read-only notification (`partner.reservation_extension_confirmed`) to the partner.
4. **Single Active Hold Rule:** Only one non-expired `awaiting_payment` extension may exist per reservation at any instant.

---

## 2. Extension State Machine (`App\Enums\ReservationExtensionStatus`)

Implemented in `app/Enums/ReservationExtensionStatus.php`:

| Enum Case | Backing Value | UI Label | Terminal? | Purpose & Transition Rules |
| --- | --- | --- | --- | --- |
| `AwaitingPayment` | `awaiting_payment` | `Awaiting Payment` | No | Created by `CreateStayExtension::execute()` with 15-minute `payment_deadline_at` (`timings.checkout_expiry_minutes`). Reserves room continuity against competing bookings. |
| `Confirmed` | `confirmed` | `Confirmed` | Yes | Reached atomically in `ConfirmStayExtension::confirmPaid()` on valid pre-deadline capture while stay has not checked out / cancelled / expired / reviewed. |
| `Expired` | `expired` | `Expired` | Yes | Reached by `ReconcileExpiredExtensions::execute()` (and lazily checked via `isActiveHold()`) when `payment_deadline_at` passes without payment. Releases temporary extension hold immediately. |
| `Cancelled` | `cancelled` | `Cancelled` | Yes | Customer-initiated via `CancelStayExtension::execute()` OR automatic cleanup when partner completes checkout (`ReservationFulfillmentService`) or reservation cancels. |
| `Failed` | `failed` | `Failed` | Yes | Reserved terminal state when gateway order fails prior to capture. |
| `RequiresReconciliation` | `requires_reconciliation` | `Payment Under Review` | Yes | Safety fallback set by `ConfirmStayExtension::confirmPaid()` when payment captures *after* `payment_deadline_at`, *after* partner checkout, *after* room reallocation conflict, or *under* eligibility violation (`requires_refund_review = true`, `failure_reason` set, original dates preserved). |

---

## 3. Comprehensive Eligibility Gates (`StayExtensionEligibilityService`)

Evaluated deterministically in `App\Services\Reservations\StayExtensionEligibilityService::evaluate()`:

| Gate Order | Rejection `reason_code` | Server Condition |
| --- | --- | --- |
| 1 | `unauthorized` | `$actingUser` does not own `$reservation->user_id` |
| 2 | `reservation_not_confirmed` | `$reservation->status !== ReservationStatus::Confirmed` |
| 3 | `unpaid_reservation` | Non-zero booking lacks captured payment |
| 4 | `already_checked_out` | `$reservation->checked_out_at !== null` or `fulfillment_status === CheckedOut` |
| 5 | `confirmed_no_show` | `$reservation->no_show_confirmed_at !== null` |
| 6 | `fulfillment_review_pending` | `isNoShow()` (partner-reported) or `isFulfillmentReviewRequired()` |
| 7 | `refund_review_active` | `$reservation->requires_refund_review === true` |
| 8 | `extension_reconciliation_pending` | Any prior `ReservationExtension` in `RequiresReconciliation` (`has_reconciliation_issue: true`) |
| 9 | `stay_window_ended` / `checkout_date_passed` | Checked-in stays rejected after IST `effectiveCheckoutDate()`; un-checked-in stays rejected at/after `scheduledCheckOutAt` |
| 10 | `open_protection_case` | Non-resolved/closed `CustomerProtectionCase` exists |
| 11 | `relocation_in_progress` | `ReservationRelocation` in `Draft` / `Offered` / `Accepted` |
| 12 | `refund_in_progress` | `ReservationRefund` in `Requested` / `Approved` / `Pending` / `Uncertain` / `Processing` |
| 13 | `property_ineligible` | Property unverified/inactive/not booking-eligible, owner inactive/unverified, city/category inactive, or room type inactive |
| 14 | `missing_room_allocation` / `allocated_room_inactive` | Empty/partial physical allocation or any allocated room not `PropertyRoomStatus::Active` |
| 15 | `pending_extension_exists` | Active non-expired `awaiting_payment` extension exists (returns `active_extension` for resume/cancel UI) |

---

## 4. Chained Extensions Flow

Confirmed extensions can be chained indefinitely as long as availability and eligibility hold:
1. Initial booking: `2026-12-06` -> `2026-12-09` (`checkout_date = 2026-12-09`, `effective_checkout_date = null`).
2. Extension #1 (`sequence_number = 1`, Daily `+1`): `previous_checkout_date = 2026-12-09` -> `new_checkout_date = 2026-12-10`; upon confirmation, `effective_checkout_date = 2026-12-10`, `confirmed_extension_days = 1`, `confirmed_extensions_count = 1`.
3. Extension #2 (`sequence_number = 2`, Weekly `+7`): quoted from `effectiveCheckoutDate()` (`2026-12-10` -> `2026-12-17`); upon confirmation, `effective_checkout_date = 2026-12-17`, `confirmed_extension_days = 8`, `confirmed_extensions_count = 2`.
4. `reservations.checkout_date` stays `2026-12-09` permanently.
