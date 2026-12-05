# CG-08: Fulfillment, Checkout, No-Show, and Customer Protection

**Document:** `docs/cg-08-stay-extension-modification/06_FULFILLMENT_CHECKOUT_NO_SHOW_AND_PROTECTION.md`
**Primary Services / Actions:** `ReservationFulfillmentService`, `ReservationLifecycle`, `RelocationMatchingService`, `CreateRelocationOffer`, `ProcessRelocationDecision`, `ConfirmStayExtension`

---

## 1. Fulfillment & Effective Checkout Continuity

`ReservationFulfillmentService` reads `$reservation->effectiveCheckoutDate()` rather than only raw `checkout_date`:
- **Scheduled Checkout Date/Time (`scheduledCheckOutAt()`):** Computes standard `08:00:00 IST` on `effectiveCheckoutDate()`, preventing premature overdue-stay or checkout warnings on extended stays.
- **No-Show Evaluation & Overdue Tracking:** No-show deadlines, `TIJUM_NO_SHOW_GRACE_HOURS` non-forfeiture rules, and administrative arrival reviews respect effective stay boundaries and block extensions once flagged (`isNoShow()`, `isFulfillmentReviewRequired()`, or `no_show_confirmed_at !== null`).
- **Checkout & No-Show Cleanup:** When a partner or admin executes checkout (`checkOut()`) or confirms a `NoShow` administrative correction (`ReservationFulfillmentService::adminCorrectFulfillment()`), any remaining non-terminal `AwaitingPayment` extensions (and unpaid `Pending`/`Initiated` extension payments) are automatically cancelled inside the locked transaction, and `StayExtensionEligibilityService` immediately returns `already_checked_out` or `fulfillment_review_pending` for subsequent quote/extension requests.
- **Room Swap & Inventory Destruction Guards:** `SaveReservationAllocations` validates room swaps through the full extended horizon including active `AwaitingPayment` extension `new_checkout_date` and refreshes `allocated_room_snapshot` under the property lock (`test_c7`). `TogglePropertyOperationalStatus`, `SavePropertyRoomType`, `DeleteOrDeactivateRoomType`, and `PropertyRoomController::destroy()` block property closure, room-type deactivation, or active/held room deletion whenever `ReservationExtension::activeHold()` holds future/checkout-day continuity capacity.
- **Check-In / Checkout Race Protection (`test_c4`):** Verified under MySQL 8: if a partner completes checkout first while an extension confirmation races concurrently, `ConfirmStayExtension` detects `$lockedReservation->checked_out_at !== null`, sets `RequiresReconciliation` (`requires_refund_review = true`), preserves checked-out state, and never retroactively re-opens a completed stay.

---

## 2. Reservation Cancellation Compatibility (`ReservationLifecycle`)

When an initial reservation is cancelled (prior to check-in or via admin resolution):
- All open `AwaitingPayment` extensions are automatically cancelled cleanly so held extension dates are immediately released.
- Owner cancellation timestamps (`cancelled_at`) use UTC (`CarbonImmutable::now()`) consistently alongside `ReservationRelocation::created_at`, ensuring `RelocationMatchingService::assertSource()` validates post-cancellation relocation windows cleanly without timezone offset skew.
- Any extension already confirmed prior to a rare administrative cancellation preserves audit linkage and triggers refund/settlement reconciliation.

---

## 3. Customer Protection & Relocation Workflows

- **Blocking Extensions During Active Protection / Relocation:** If an open `CustomerProtectionCase` (non-resolved/closed), `ReservationRelocation` (`Draft` / `Offered` / `Accepted`), or unresolved `ReservationRefund` exists on the reservation, `StayExtensionEligibilityService` pauses self-service extensions until the protection/refund workflow resolves cleanly.
- **Relocation DateSpan & Combined Pricing Continuity (`RelocationMatchingService`, `CreateRelocationOffer`, `ProcessRelocationDecision`):** When matching replacement rooms or computing relocation coverage, refunds, and partner settlements, relocation services evaluate `effectiveCheckoutDate()`, sum all confirmed segments (including `OwnerCancelled` stays carrying confirmed `ReservationExtension` segments), and split destination settlement items/Route transfers cleanly across all source `InitialBooking` and `StayExtension` captured payments (`test_owner_cancelled_extended_stay_relocation_prices_full_nights_and_funds_across_base_and_extension_payments`).
