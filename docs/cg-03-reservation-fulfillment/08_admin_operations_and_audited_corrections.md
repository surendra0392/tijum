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
  - Renders `canManageFulfillment`-gated **Audited Fulfillment Correction** form (`operations.manage` or `bookings.manage` required; read-only notice rendered for view-only roles such as `CustomerSupport`, with backend `403` enforcement).
  - Surfaces flash status banners and `role="alert"` error banners (including active settlement reversal lock errors).
  - Renders the complete append-only `fulfillment_events` timeline.

## 4. Verified Interactive Admin Browser QA (Isolated `qa-admin.sqlite` Server)

Verified live in Chromium against `http://127.0.0.1:8099` (`0` console errors, `0` uncaught page errors):
1. **Authorized Operations Sign-In + Real 2FA Challenge:** `ops.qa@tijum.test` authenticated through `/admin/login` and `/admin/two-factor-challenge` (`QA-OPS-1111-AAAA`).
2. **Mandatory Audit Reason & No-Show Overturn (`TIJ-QA-NOSHOW-1`):** `<10` character reason kept `Apply Audited Correction` disabled; submitting `overturn_no_show` updated status to `Awaiting Arrival`, cleared flags, **preserved `Room 101` active allocation**, and appended `admin overturn no show (no_show -> awaiting_arrival)` to the immutable timeline.
3. **Admin Confirm No-Show & Room Release (`TIJ-QA-NOSHOW-2`):** Submitting `confirm_no_show` transitioned flags to `No-Show Confirmed`, released `Room 102` active allocation (`0 rooms`), and appended `admin confirm no show` to the immutable timeline.
4. **Settlement Reversal Protection (`TIJ-QA-SETTLED-1`):** Submitting `reverse_check_out` on a reservation included in `SET-QA-LIVE-01` rendered `"Fulfillment cannot be reversed because this stay is already included in an active or settled partner payout."` and preserved `Checked Out`.
5. **Unauthorized Role Read-Only UI + Server `403` (`support.qa@tijum.test`):** Confirmed read-only notice with `0` correction submit controls in the UI, and verified a CSRF-authenticated POST to `/admin/reservations/TIJ-QA-NOSHOW-1/fulfillment-correction` returned HTTP `403`.
