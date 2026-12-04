# CG-08: Fulfillment, Checkout, No-Show, and Customer Protection

**Document:** `docs/cg-08-stay-extension-modification/06_FULFILLMENT_CHECKOUT_NO_SHOW_AND_PROTECTION.md`
**Primary Services / Actions:** `ReservationFulfillmentService`, `ReservationLifecycle`, `RelocationMatchingService`, `CreateRelocationOffer`, `ProcessRelocationDecision`, `ConfirmStayExtension`

---

## 1. Fulfillment & Effective Checkout Continuity

`ReservationFulfillmentService` reads `$reservation->effectiveCheckoutDate()` rather than only raw `checkout_date`:
- **Scheduled Checkout Date/Time (`scheduledCheckOutAt()`):** Computes standard `08:00:00 IST` on `effectiveCheckoutDate()`, preventing premature overdue-stay or checkout warnings on extended stays.
- **No-Show Evaluation & Overdue Tracking:** No-show deadlines, `TIJUM_NO_SHOW_GRACE_HOURS` non-forfeiture rules, and administrative arrival reviews respect effective stay boundaries and block extensions once flagged (`isNoShow()`, `isFulfillmentReviewRequired()`, or `no_show_confirmed_at !== null`).
- **Checkout Execution Cleanup:** When a partner or admin executes checkout (`checkOut()`), any remaining non-terminal `AwaitingPayment` extensions on that reservation are automatically cancelled inside the locked transaction (`Cancel` reason recorded), and `StayExtensionEligibilityService` immediately returns `already_checked_out` for any subsequent quote/extension request.
- **Check-In / Checkout Race Protection (`test_c4`):** Verified under MySQL 8: if a partner completes checkout first while an extension confirmation races concurrently, `ConfirmStayExtension` detects `$lockedReservation->checked_out_at !== null`, sets `RequiresReconciliation` (`requires_refund_review = true`), preserves checked-out state, and never retroactively re-opens a completed stay.

---

## 2. Reservation Cancellation Compatibility (`ReservationLifecycle`)

When an initial reservation is cancelled (prior to check-in or via admin resolution):
- All open `AwaitingPayment` extensions are automatically cancelled cleanly so held extension dates are immediately released.
- Any extension already confirmed prior to a rare administrative cancellation preserves audit linkage and triggers refund/settlement reconciliation.

---

## 3. Customer Protection & Relocation Workflows

- **Blocking Extensions During Active Protection / Relocation:** If an open `CustomerProtectionCase` (non-resolved/closed), `ReservationRelocation` (`Draft` / `Offered` / `Accepted`), or unresolved `ReservationRefund` exists on the reservation, `StayExtensionEligibilityService` pauses self-service extensions until the protection/refund workflow resolves cleanly.
- **Relocation DateSpan Continuity (`RelocationMatchingService`, `CreateRelocationOffer`, `ProcessRelocationDecision`):** When matching replacement rooms or computing relocation coverage and subsidies, relocation services evaluate `effectiveCheckoutDate()` and `combinedTotalAmountMinor()` so extended guests are matched against properties/rooms covering their full extended stay rather than only the truncated initial checkout date.
