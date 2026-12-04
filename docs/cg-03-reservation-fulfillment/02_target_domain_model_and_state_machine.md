# CG-03 — Target Domain Model & Stay Lifecycle State Machine

## 1. Two-Layer Truth Model

CG-03 separates **Commercial Reservation Contract State** from **Physical Operational Fulfillment State**:

1. **Booking Contract (`ReservationStatus`):**
   - `awaiting_payment`, `confirmed`, `cancelled`, `expired`
   - Governs payment capture, inventory hold/consumption, and booking dates/pricing.
   - Dates (`check_in_date`, `checkout_date`), price (`total_amount_minor`), and reserved quantity remain immutable upon early departure or late checkout unless explicitly modified by separate commercial policy workflows.

2. **Fulfillment Lifecycle (`ReservationFulfillmentStatus`):**
   - `awaiting_arrival`: Confirmed stay awaiting physical arrival (`checked_in_at === null`, not no-show).
   - `checked_in`: Guest physically verified at reception (`checked_in_at !== null`, `checked_out_at === null`).
   - `checked_out`: Stay completed at departure (`checked_out_at !== null`).
   - `no_show`: Property (or Admin) reported guest did not arrive (`no_show_reported_at !== null`).
   - `review_required`: Administrative hold/dispute state requiring manual resolution before normal completion or settlement progression.

## 2. Canonical Stay Timing Policy (`Asia/Kolkata`)

Evaluated by `StayTimingPolicy` + `ReservationFulfillmentService`:
- **Standard Check-In:** `09:00 IST` on `check_in_date`
- **Earliest Approved Early Check-In:** `07:00 IST` on `check_in_date` (when room type permits early check-in, customer requested arrival time, and host explicitly calls `approveEarlyCheckIn()`)
- **Standard Check-Out:** `08:00 IST` on `checkout_date`
- **No-Show Reporting Window (`TIJUM_NO_SHOW_GRACE_HOURS=0`):** Merely prevents partner no-show reporting *before* `scheduled_check_in_at + graceHours` (`09:00 IST`). Passing check-in never triggers automatic cancellation, payment forfeiture, customer penalty, or physical room release: overdue stays remain in `awaiting_arrival` (`stay_condition = arrival_overdue`), while partner reports create an unconfirmed `no_show_reported` review state preserving physical room allocations until TIJUM operations confirms or overturns.

## 3. State Transition Matrix

| From State | Action | Preconditions | To State | Side Effects |
| --- | --- | --- | --- | --- |
| `awaiting_arrival` | `approveEarlyCheckIn` | Confirmed, not checked in/no-show, `early_check_in_requested = true` & valid room-type policy | `awaiting_arrival` | Sets `early_check_in_approved_at`; does **not** set `checked_in_at` |
| `awaiting_arrival` | `confirmCheckIn` | Confirmed, captured payment exists, full room allocation exists, `clock >= earliestPermittedCheckInAt` (or `adminOverride`) | `checked_in` | Sets `checked_in_at`, actor/notes; logs `check_in_confirmed` (or `admin_check_in_override`); notifies customer |
| `awaiting_arrival` | `reportNoShow` | Confirmed, not checked in/out, `clock >= scheduledCheckIn + graceHours`, reason >= 10 chars | `no_show` (`no_show_reported`) | Sets `no_show_*` & review reason, **preserves active physical room allocations & history**, logs `no_show_reported`, notifies customer + admins |
| `no_show` (`no_show_reported`) | Admin `confirm_no_show` | Admin with `operations.manage`/`bookings.manage`, `no_show_confirmed_at === null`, active-settlement guard | `no_show` (`no_show_confirmed`) | Sets `no_show_confirmed_at`, archives active rooms in `room_allocation_history` (`released`) and deletes active allocations, logs `admin_confirm_no_show` |
| `no_show` | Admin `overturn_no_show` | Admin with `operations.manage`/`bookings.manage`, active-settlement guard | `awaiting_arrival` | Clears `no_show_*` & review reason, keeps original physical room allocations intact, logs `admin_overturn_no_show` |
| `awaiting_arrival` | Customer/Owner Cancel | Confirmed, `checked_in_at === null && checked_out_at === null && !isNoShow()` | `cancelled` | Releases inventory & queues refund per policy |
| `checked_in` | `confirmCheckOut` | `checked_in_at !== null && checked_out_at === null` | `checked_out` | Sets `checked_out_at`, classifies `early_departure` (`clock < checkout_date 00:00` or flag), `scheduled_departure`, or `delayed_departure`; logs event; notifies customer |
| Any confirmed | `adminCorrectFulfillment` | Admin permission (`reservations.manage` / `operations.manage`), audit reason >= 10 chars, active-settlement guard on checkout reversal | Target state per action | `reverse_check_in`, `reverse_check_out`, `confirm_no_show`, `overturn_no_show`, `flag_review_required`, `clear_review_required`, `override_check_in`, `override_check_out` |

## 4. Derived Condition Evaluation

`ReservationFulfillmentService::evaluateSnapshot()` computes runtime read-only flags:
- `is_overdue_arrival`: `fulfillment_status === awaiting_arrival` and `clock > scheduled_check_in_at`
- `is_overdue_checkout`: `fulfillment_status === checked_in` and `clock > scheduled_check_out_at`
- `is_early_departure_now`: Checked in and current IST timestamp is prior to scheduled checkout calendar day (`00:00 IST` of `checkout_date`)
- `is_legacy_unrecorded`: Historical confirmed reservation with `fulfillment_status === null`, `checked_in_at === null`, `checked_out_at === null`
