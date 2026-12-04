# CG-03 — Current-State Audit & Gap Analysis

## 1. Pre-CG-03 Baseline Audit

Inspection of baseline commit `70156a5df5adcb3e02b5c7762825d494f2d66af3` identified the following concrete structural and UI defects across backend services, web views, API resources, and mobile screens:

### 1.1 Domain & State Defects
- **Missing Fulfillment State Machine:** `reservations` tracked only `checked_in_at`, `checked_out_at`, and `status` (`awaiting_payment`, `confirmed`, `cancelled`, `expired`), leaving no persisted distinction for no-shows, early departures, or operational disputes/review holds.
- **Unchecked Front-Desk Preconditions:** Owner and admin endpoints allowed checking in bookings lacking verified captured payment, missing physical room allocation, or occurring prior to the guest's permissible `09:00` / approved `07:00` IST check-in window.
- **Check-In vs Cancellation Contradiction:** `ReservationPolicy` and `ReservationLifecycle::cancel()` checked only `status->canBeCancelled()`, allowing post-check-in cancellations on confirmed reservations.
- **Unprotected Checkout Reversal:** `AdminCheckInController::undoCheckIn()` and `AdminCheckOutController::undoCheckOut()` required no audit reason and could reverse `checked_out_at` even after a booking entered a `PartnerSettlementItem`.

### 1.2 Web & API Contract Bugs
- **Invalid Customer Dispute Categories (`resources/js/pages/reservations/show.tsx`):** The Report-a-Problem modal posted legacy/non-existent category slugs (`room_type_mismatch`, `cleanliness_hygiene`, `safety_hazard`, `amenity_falsified`, `other`) rejected by `ReportProblemRequest` against `CaseCategory`.
- **Admin Overstay & Check-Out Row Bug (`AdminCheckOutController.php` & `admin/operations/check-outs/index.tsx`):** Overstay queries omitted `whereNotNull('checked_in_at')`, flagging un-arrived bookings as overstays, while the table rendered an active `"Mark Checked-Out"` action on rows where `!is_checked_in` (triggering 422 failures).
- **Admin Summary Context Mismatch (`Admin\Reservations\ReservationController::index()`):** Omitted `'admin'` viewer context to `ReservationData::summary()`, causing `ReservationSummaryCard` to render `"Assign Room"` cues for admins.
- **UTC vs IST Date Drift:** Multiple frontend date helpers (`new Date().toISOString().split('T')[0]`) and API dashboard queries (`OwnerDashboardController`, `OwnerReservationController`) used UTC `now()` instead of `Asia/Kolkata`.
- **Customer Physical Room Number Exposure (`ReservationResource.php`):** API responses returned `primary_room_number`, `allocations`, and `is_allocated` regardless of whether the authenticated token belonged to a customer or owner.

### 1.3 Mobile Parity Gaps (`apps/mobile`)
- Partner booking detail `(partner)/reservations/[reference].tsx` checked `physical_room_id` alone instead of total allocated quantity against `reservation.quantity`, formatted ISO timestamps unformatted/UTC, and lacked a synchronous `useRef` guard before `Alert.alert` confirmation prompts.
- Customer mobile support screen omitted `property_unavailable`, `owner_cancelled`, `property_mismatch`, and `fulfillment_dispute`.
- Partner stage filters (`upcoming`, `past`, `cancelled`) omitted `arrivals`, `in_house`, `departures`, `overdue`, and `no_show`.

## 2. Gap Remediation Matrix

| Gap Area | Root Cause | CG-03 Resolution |
| --- | --- | --- |
| Fulfillment Lifecycle & Concurrency | Direct model mutation methods | Centralized `ReservationFulfillmentService` with `Property -> Reservation` row locks + idempotency keys |
| Immutable Audit Trail | Nullable columns only | Append-only `reservation_fulfillment_events` table + `LogicException` mutation guard |
| Financial / Review Coupling | Missing status filters | `SettlementCalculationService`, `ApprovePartnerSettlement`, `ReleasePartnerSettlement`, `ReviewEligibilityService` updated |
| Customer Privacy | Missing role gate in API Resource | Scoped room numbers and reception notes strictly to Owner/Admin actors |
| Broken Dispute Categories & IST Drift | Hardcoded client strings & UTC calls | Aligned `CaseCategory::FulfillmentDispute`, IST helpers (`getTodayIsoIST`, `Asia/Kolkata`), and Stage filters |
