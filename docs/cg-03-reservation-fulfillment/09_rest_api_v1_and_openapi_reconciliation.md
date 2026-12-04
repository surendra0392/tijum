# CG-03 — REST API v1 & OpenAPI Reconciliation

## 1. Endpoints Added & Reconciled (`routes/api.php`, `OwnerReservationController.php`, `OwnerDashboardController.php`)

- **Added:**
  - `POST /api/v1/owner/reservations/{reference}/approve-early-check-in` (`api.v1.owner.reservations.approve-early-check-in`)
  - `POST /api/v1/owner/reservations/{reference}/no-show` (`api.v1.owner.reservations.no-show`)
- **Upgraded:**
  - `GET /api/v1/owner/dashboard`: Switched date bounds to `Asia/Kolkata`, excluded `NoShow` from `today_arrivals` and `active_reservations`, and added `overdue_arrivals`, `overdue_departures`, and `no_shows` counters.
  - `GET /api/v1/owner/reservations`: Expanded `stage` enum to `arrivals`, `in_house`, `departures`, `overdue`, `no_show`, `upcoming`, `past`, `cancelled` using IST calendar evaluation.
  - `POST /api/v1/owner/reservations/{reference}/check-in` & `check-out`: Delegated to `ReservationFulfillmentService` with `Idempotency-Key` request header deduplication and optional `departure_reason` on check-out. Return standardized 422 `FULFILLMENT_VALIDATION_ERROR` payloads on precondition failures.

## 2. Resource Privacy & Contract Fixes (`app/Http/Resources/Api/V1/ReservationResource.php`)

- Embedded `fulfillment` snapshot object alongside `fulfillment_status`, `is_no_show`, `early_check_in_approved`, `early_check_in_approved_at`, `early_departure`, `departure_classification`, `departure_reason`, `no_show_reported_at`, `no_show_confirmed_at`, and `no_show_reason`.
- Fixed `is_cancellable` and `can_cancel` so checked-in, checked-out, and no-show stays consistently return `false`.
- **Privacy Enforcement:** Moved `is_allocated`, `primary_room_number`, `allocations`, `check_in_notes`, `checkout_notes`, and `room_stay_history` strictly inside the `$isOwner` conditional block so Customer API responses never leak room numbers or internal staff notes.

## 3. OpenAPI Documentation (`docs/api/openapi-v1.yaml`)

Updated OpenAPI v1 specification with `/owner/reservations`, `approve-early-check-in`, `check-in`, `check-out`, `no-show`, `Idempotency-Key` header parameters, `ReservationFulfillmentStatus`, and `FulfillmentSnapshot` component schemas.
