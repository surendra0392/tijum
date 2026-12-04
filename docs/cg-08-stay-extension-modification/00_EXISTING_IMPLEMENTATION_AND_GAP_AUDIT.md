# CG-08: Existing Implementation and Gap Audit

**Document:** `docs/cg-08-stay-extension-modification/00_EXISTING_IMPLEMENTATION_AND_GAP_AUDIT.md`
**Initiative:** TIJUM — CG-08 Stay Extension, Continuous Accommodation & Controlled Reservation Modification
**Baseline Prior Commit (origin/main):** `2b26d6e6ce51582345f153a26bf0043b4bf5564e` (CG-07 accepted push; GitHub Actions run `47401745718`)
**CG-08 Implementation Commit (local main):** `21fd4ce33dca296a9878a29a4e95591c66c3327f` (unpushed locally on `main`)

---

## 1. Purpose of Audit

Prior to implementing CG-08, the TIJUM platform already operated end-to-end initial reservation booking, Razorpay payment capture, room allocation (`ReservationRoomAllocation`), arrival/checkout fulfillment (`ReservationFulfillmentService`), settlement calculation (`PartnerSettlement` / `PartnerSettlementItem`), notifications (`NotificationEventCatalogue`), customer reviews, loyalty rewards, and CG-07 partner analytics. This audit verified what already existed vs. what was genuinely missing to support **instant, self-service stay extensions with same-room continuity and no partner approval gate**.

---

## 2. Pre-CG-08 Baseline Inventory (Reused Without Rebuilding)

| Component | Verified Existing Class / Schema | Reuse Decision in CG-08 |
| --- | --- | --- |
| Stay timing policy | `App\Services\StayTimingPolicy` (`Asia/Kolkata`, standard check-in `12:00:00`, check-out `08:00:00`) | **Reused** via `durationDays()` & `getStandardCheckOutTime()` |
| Authoritative pricing engine | `App\Services\ReservationPricingService` (`quote()`) | **Reused** for daily (`1d`), weekly (`7d`), monthly (`30d`) extension pricing |
| Room availability & allocations | `App\Services\ReservationAvailabilityService`, `ReservationRoomAllocation`, `SaveReservationAllocations` | **Extended** in-place to factor `effectiveCheckoutDate()` and active `awaiting_payment` extension holds |
| Razorpay gateway & Route splits | `App\Services\Payments\RazorpayGateway`, `App\Services\Payments\RazorpayRouteService` | **Reused** for extension orders, signature verification, webhook HMAC verification, and per-item Route transfers |
| Settlement & GST calculation | `CommissionCalculationService`, `TaxCalculationService`, `SettlementCalculationService`, `ApprovePartnerSettlement`, `ReleasePartnerSettlement` | **Extended** to emit distinct `StayExtensionPayable` (`stay_extension_payable`) settlement items |
| Customer KYC gatekeeping | `CUSTOMER_KYC_*` flags in `.env.example`, `phpunit.xml`, `phpunit.mysql.xml.dist` | **Preserved disabled** (`false` / `disabled`) per CG-01 hold |
| Partner analytics & reliability | `PartnerAnalyticsService`, `PartnerReliabilityService`, `AdminDashboardMetricsService` | **Extended** cleanly to attribute confirmed extensions to realized gross revenue without inflating booking count |

---

## 3. Confirmed Architectural & Functional Gaps

The pre-CG-08 codebase had the following confirmed gaps:

1. **No First-Class Extension Entity:** `reservations` stored only a mutable-by-convention or single `checkout_date` and a 1:1 `total_amount_minor` + initial `ReservationPayment`, with no `reservation_extensions` ledger, sequence numbering, or immutable baseline separation.
2. **Immutable Original vs. Effective Checkout Separation Missing:** Fulfillment, availability, settlement hold windows, reviews, loyalty qualification, and scheduled reminder jobs read `reservations.checkout_date` directly. Extending a stay by overwriting `checkout_date` would erase audit provenance, break commission snapshots on the original booking, and blur base vs. extended settlement obligations.
3. **No Same-Room Continuity Lock & Overlap Prevention:** Competing new bookings, room maintenance blocks (`PropertyAvailabilityBlock`), room deactivation (`DeleteOrDeactivateRoomType`), and physical room swaps (`SaveReservationAllocations`) did not evaluate extension hold intervals (`[previous_checkout_date, new_checkout_date)`).
4. **No Purpose-Scoped Payment & Late-Capture Reconciliation Path:** `ReservationPayment` lacked `payment_purpose` (`initial_booking` vs. `stay_extension`) and `reservation_extension_id`, risking payment collisions and silent extension confirmation after hold expiry or partner checkout.
5. **No Web or Mobile UI / API Parity for Stay Extensions:** Customers could not view live daily/weekly/monthly extension quotes, hold/cancel pending extension payments, or view split receipts; Partners and Admins had no visibility into extended checkout dates, extension trails, or late-capture reconciliation flags.

---

## 4. Intentional Exclusions (Invariants Preserved)

- **No Partner Approval Gate:** Paid extensions confirm immediately on capture without awaiting owner approval (`TIJUM` direct-booking parity).
- **No Recurring Tenancy / Rent Engine:** Extensions strictly follow daily (`+1 day`), weekly (`+7 days`), or monthly (`+30 days`) prepaid packages.
- **No Arbitary Rescheduling / Date-Shortening Engine:** Original `check_in_date` and `checkout_date` remain immutable once confirmed.
- **No Room Leakage to Customers:** Physical `room_number` snapshots reside in `allocated_room_snapshot` / partner & admin views only; customer web/mobile/API payloads expose room counts/mode only.
- **CG-02 & CG-05 Hold Preserved:** Customer KYC remains disabled and unforced across config and test harnesses.
