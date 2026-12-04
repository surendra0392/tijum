# CG-08: Pricing, Tax, Commission, and Promotion Rules

**Document:** `docs/cg-08-stay-extension-modification/04_PRICING_TAX_COMMISSION_AND_PROMOTION_RULES.md`
**Primary Classes:** `App\Services\Reservations\StayExtensionQuoteService`, `App\Services\ReservationPricingService`, `App\Services\Financial\CommissionCalculationService`, `App\Services\Financial\TaxCalculationService`

---

## 1. Authoritative Server-Side Package Pricing

All quotes are computed strictly server-side from the room category's configured minor-unit rates (`daily_rate_minor`, `weekly_rate_minor`, `monthly_rate_minor`) via `ReservationPricingService::quote()` using the **existing reservation's `quantity`** (`guest_count` in shared beds / `quantity` in private rooms) starting at `effectiveCheckoutDate()`:

| Duration Package | Added Nights (`StayTimingPolicy::durationDays`) | Rate Source | Package Label Pattern |
| --- | --- | --- | --- |
| `daily` | `1` day | `roomType->daily_rate_minor * quantity` | `Daily (+1 day)` |
| `weekly` | `7` days | `roomType->weekly_rate_minor * quantity` | `Weekly (+7 days)` |
| `monthly` | `30` days | `roomType->monthly_rate_minor * quantity` | `Monthly (+30 days)` |

### Client Tamper Protection
1. **Quote Hashing:** `StayExtensionQuoteService::buildQuoteHash()` signs `reservationId | previousCheckoutDate | durationType | newCheckoutDate | unitRateMinor | totalAmountMinor | foodFlags` using `hash_hmac('sha256', ..., config('app.key'))`.
2. **Authoritative Re-Computation inside Lock:** `CreateStayExtension::execute()` ignores any client-submitted `unit_rate_minor` / `total_amount_minor` / `new_checkout_date` / dates, re-quotes inside the `lockForUpdate()` transaction, and rejects stale `expected_total_amount_minor` or mismatched `quote_hash` with HTTP `422 ValidationException`.
3. **Minimum Razorpay Order Floor:** Rejects extension totals below `100` minor units (`₹1.00`).
4. **Live Food Snapshot Comparison:** Records current `Property` food inclusions (`food_provided`, `breakfast_included`, `lunch_included`, `dinner_included`) directly on `reservation_extensions` and sets `food_differs_from_original = true` if meal offerings changed since original booking so Web/Mobile/Receipt UI disclose any change truthfully.

---

## 2. Commission, GST, and TDS Treatment

- **Locked-In Extension Commission Snapshot (`CommissionCalculationService::snapshotCommissionOnExtension()`):** Snapshots the currently active `PartnerCommissionAgreement` (or configured default BPS), `commission_base_type`, `commission_rate_bps`, `commissionable_base_minor`, `commission_amount_minor`, `commission_tax_amount_minor` (`18%` GST via `TaxCalculationService`), `net_partner_payable_minor`, and `commission_status = snapshotted` at extension creation.
- **Additive Isolation:** Initial booking commission columns on `reservations` are never overwritten or recalculated when extensions confirm. Each `ReservationExtension` carries its own authoritative immutable commission & tax ledger snapshot.

---

## 3. Loyalty & Promotion Handling

- **No Arbitrary Retroactive Discount Replay:** Extension packages do not silently reuse one-time initial booking coupon/referral discounts on subsequent stays, preventing promo abuse.
- **Loyalty Reward Qualification Compatibility:** `LoyaltyPointsService` and `QualifyPendingRewardsCommand` inspect `effectiveCheckoutDate()` / effective stay completion so downstream reward qualification waits until the customer's actual extended checkout completes without premature forfeiture or duplicate awards.
