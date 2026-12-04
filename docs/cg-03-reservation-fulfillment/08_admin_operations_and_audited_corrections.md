# CG-03 — Admin Operations & Audited Fulfillment Corrections

## 1. Admin Operations Check-Ins (`AdminCheckInController.php`, `admin/operations/check-ins/index.tsx`)

- Fixed client-side UTC date drift by replacing `new Date().toISOString().split('T')[0]` with `getTodayIsoIST()` and IST-pinned relative date calculations.
- Added `overdue` and `no_show` tabs/filters matching `ReservationFulfillmentService` logic.
- Undo Check-In (`POST admin/operations/check-ins/{reservation}/undo`) now requires a mandatory audit `reason` (min 10 chars), delegates through `adminCorrectFulfillment(..., 'reverse_check_in', ...)`, and writes an immutable `ReservationFulfillmentEvent`.

## 2. Admin Operations Check-Outs (`AdminCheckOutController.php`, `admin/operations/check-outs/index.tsx`)

- Fixed critical pre-existing overstay query defect: added `whereNotNull('checked_in_at')` so un-arrived bookings are never counted as overstays.
- Fixed UI row crash: removed `"Mark Checked-Out"` action when `!res.is_checked_in`, replacing it with a `Not Checked In` status badge and `Inspect` link.
- Added `departure_reason` input for early departures inside the Check-Out modal and mandatory >=10 char `reason` in the Undo Check-Out confirmation modal.

## 3. Admin Reservation Oversight & Correction Panel (`Admin\Reservations\ReservationController.php`, `admin/reservations/index.tsx` & `show.tsx`)

- Fixed `index()` viewer context (`'admin'`) so `ReservationSummaryCard` no longer prompts admins with owner-only room allocation actions.
- Added `search` and `fulfillment_status` filters (`awaiting_arrival`, `checked_in`, `checked_out`, `no_show`, `review_required`).
- Added **Stay Fulfillment Oversight & Audited Correction** panel on `admin/reservations/show.tsx`:
  - Displays verified `fulfillment` snapshot, IST actual check-in/out times, early departure reason, no-show details, and review flags.
  - Submits audited corrections to `POST admin/reservations/{reservation}/fulfillment-correction` (`admin.reservations.fulfillment.correct`) across 8 supported actions: `reverse_check_in`, `reverse_check_out`, `confirm_no_show`, `overturn_no_show`, `flag_review_required`, `clear_review_required`, `override_check_in`, `override_check_out`.
  - Renders the complete append-only `fulfillment_events` timeline.
