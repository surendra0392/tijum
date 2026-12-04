# CG-03 — Customer Web & Mobile UX Specification

## 1. Customer Web (`resources/js/pages/reservations/show.tsx` & Components)

1. **Stay Fulfillment Progress Stepper & Banner:**
   - Visual 3-stage itinerary indicator (`Confirmed` -> `Checked In` / `No-Show` / `Awaiting Check-In` -> `Checkout`) with responsive mobile stacking (`flex-col` -> `sm:grid sm:grid-cols-3`).
   - Exact actual timestamps rendered in `Asia/Kolkata` (`formatReservationDateTimeShort`).
   - Early check-in request state now distinguishes **pending host approval** vs **approved by property**.
   - Early checkout clearly shows `Stay completed · Early checkout` without altering original booked pricing/dates display.

2. **No-Show Visibility & Dispute Workflow:**
   - When `fulfillment.is_no_show` is active, displays an amber alert banner detailing the host's reported reason (or confirmed admin adjudication) and a direct **"Dispute No-Show"** action button that opens the Report-a-Problem drawer pre-selected to `fulfillment_dispute` (`CaseCategory::FulfillmentDispute`).
   - **Fixed Report-a-Problem Validation Contract:** Replaced legacy non-existent dropdown values (`room_type_mismatch`, `cleanliness_hygiene`, `safety_hazard`, `amenity_falsified`, `other`) with exact backend `CaseCategory` enum slugs (`fulfillment_dispute`, `room_mismatch`, `food_not_provided`, `property_unavailable`, `property_mismatch`, `safety_concern`, `booking_problem`, `payment_problem`, `refund_request`, `customer_other`).

3. **Room Number & Note Privacy:**
   - `ReservationData` and `ReservationResource` withhold `allocated_rooms`, `room_history`, `allocations`, `primary_room_number`, `check_in_notes`, and `checkout_notes` from customer payloads. Browser QA verified physical room numbers never appear in the customer DOM.

## 2. Customer Mobile (`apps/mobile`)

- Updated `app/(customer)/bookings/index.tsx` and `[reference].tsx` with `resolveFulfillmentBadge()` and `formatIstDateTime()` (`Asia/Kolkata`).
- Added No-Show dispute callout routing directly to `/(customer)/support?booking_reference=...&category=fulfillment_dispute`.
- Expanded `app/(customer)/support/index.tsx` category selector with `fulfillment_dispute`, `property_unavailable`, `property_mismatch`, and `owner_cancelled`.
- Updated `canCancelReservation()` (`src/utils/reservationState.ts`) so cancellation controls hide whenever `is_checked_in`, `is_checked_out`, or `is_no_show` is true.
