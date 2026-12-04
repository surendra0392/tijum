# TIJUM — CG-03 Executive Summary: Reservation Fulfillment, Check-In, Checkout & Stay Lifecycle Management

**Document Status:** Final Acceptance Baseline  
**Date:** 2026-12-04 (IST)  
**Target Repository Branch:** `main`  
**Origin Baseline SHA:** `70156a5df5adcb3e02b5c7762825d494f2d66af3`  
**CG-03 Code Candidate SHA:** `a02901690ee2e619e97803d8896acf9383338953`

## 1. Purpose & Business Outcome

CG-03 establishes an authoritative, auditable, concurrency-safe operational fulfillment layer across TIJUM's marketplace stays without turning TIJUM into a standalone property-management or external ERP system (explicitly keeping CG-02 external occupancy, walk-in guests, channel managers, and individual bed ERPs on hold).

Prior to CG-03, confirmed stays shared a passive booking record where check-in/check-out existed only as nullable timestamps (`checked_in_at`, `checked_out_at`) lacking:
- transactional row-level locking,
- precondition enforcement (captured payment, allocated room capacity, earliest check-in window),
- explicit early check-in approval without premature check-in,
- early departure vs scheduled checkout vs delayed departure classification,
- no-show reporting, room release, customer dispute workflow, and admin confirmation gating,
- cancellation vs attendance mutual exclusion,
- financial settlement exclusion for no-shows/review-holds and settlement-locked reversal protection, and
- immutable fulfillment event auditing.

## 2. Key Architectural Deliverables

1. **Authoritative Fulfillment State Model (`ReservationFulfillmentStatus` + `StayTimingPolicy`):**
   - Five persisted fulfillment states (`awaiting_arrival`, `checked_in`, `checked_out`, `no_show`, `review_required`) paired with derived operational timing conditions (`overdue_arrival`, `overdue_checkout`, `early_departure`, `delayed_departure`, `scheduled_departure`, `legacy_unrecorded`).
   - Canonical timezone anchored strictly to `Asia/Kolkata` (`09:00` standard check-in, `08:00` standard checkout, `07:00` earliest approved early check-in window).
2. **Serialized Command & Audit Layer (`ReservationFulfillmentService` + `ReservationFulfillmentEvent`):**
   - Pessimistic `Property -> Reservation` row locks (`lockForUpdate()`) inside database transactions.
   - Persistent `reservation_fulfillment_events` ledger enforcing append-only immutability (`LogicException` on update/delete) and `(reservation_id, idempotency_key)` uniqueness.
3. **Cross-Domain Guardrails:**
   - Cancellation blocked once `checked_in_at`, `checked_out_at`, or `no_show` exists across Customer Web, Owner Web, `ReservationPolicy`, `ReservationLifecycle`, and API v1.
   - Settlement engine excludes `no_show` and `review_required` stays, preserves legacy `null` fulfillment records on the `scheduled checkout + 24h` hold rule, and blocks checkout reversal once any active/settled payout batch exists.
   - Review eligibility blocks reviews **only** when an administrator confirms a no-show (`no_show_confirmed_at !== null`), preserving customer voice on unresolved disputes.
4. **Full Surface Parity:**
   - Web (Customer, Partner Front Desk/Dashboard/Bookings, Admin Check-Ins/Check-Outs/Reservation Oversight), REST API v1 + OpenAPI specification, and Expo React Native mobile app.
   - Strictly hides physical room allocation numbers and internal reception notes from customers.
5. **Notifications & Reminders:**
   - Expanded `NotificationEventCatalogue` from `52` to `58` active events (+17 localized channel templates) plus non-mutating daily `partner.fulfillment_overdue_alert` reminders in `tijum:send-notification-reminders`.

## 3. Production & Compliance Posture

- Customer KYC remains safely disabled per deployment policy (`CUSTOMER_KYC_ENABLED=false`, `CUSTOMER_KYC_REQUIRED_FOR_BOOKING=false`, `CUSTOMER_KYC_PROVIDER=disabled`, `CUSTOMER_KYC_TEST_MODE=false`).
- Additive migration (`2026_12_04_120000_add_fulfillment_lifecycle_to_reservations_table.php`) preserves 100% compatibility with pre-existing historical reservations without fabricating synthetic attendance timestamps.
