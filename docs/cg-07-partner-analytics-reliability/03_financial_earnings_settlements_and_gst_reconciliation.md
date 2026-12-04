# CG-07: Financial Earnings, Settlements & GST Reconciliation

## 1. Accounting Integrity Defects Repaired

During the CG-07 financial audit, five reconciliation hazards were identified and resolved across `PartnerAnalyticsService`, `OwnerSettlementController`, and `Api\V1\Owner\OwnerFinancialController`:

1. **Authoritative Settlement Status Scoping:** Summary aggregations previously included non-authoritative settlement records (`cancelled`, `failed`, `reversed`). Totals now exclude non-authoritative settlements and group payouts cleanly across:
   - `settled_or_partial_minor` (`settled`, `partially_settled`)
   - `transfer_pending_minor` (`transfer_pending`)
   - `approved_minor` (`approved`)
   - `pending_approval_minor` (`pending_approval`)
   - `on_hold_minor` (`on_hold`)
   - `draft_minor` (`draft`)
2. **Unique Reservation Counting Across Multi-Line Items:** Split-room or multi-item settlement entries sharing a `reservation_id` previously inflated booking counts inside settlement statements. Counts now aggregate unique `reservation_id` entries.
3. **Transfer Reversal Netting (`ProviderTransferReversal`):** Processed transfer reversals (`status = 'processed'`) linked via `transfer.settlement` are queried and netted from net settled proceeds so partners see true recovered/netted payout figures rather than gross transfer dispatch amounts.
4. **Removal of Hardcoded GST/TDS Assumptions:** Web statement templates (`resources/js/pages/owner/settlements/show.tsx` and `statement.tsx`) previously displayed hardcoded tax labels (`18%` / `0.1%`). These were removed in favor of server-computed minor-unit columns (`commission_amount_minor`, `commission_gst_minor`, `tds_deducted_minor`, `refund_deduction_minor`, `net_payable_minor`) so historical and varying tax rates render truthfully.
5. **CSV & Printable Statement Completeness:** `OwnerSettlementController` CSV exports and `statement.tsx` include explicit adjustment rows (`writeCsvAdjustmentRows()`) alongside `refund_deduction_minor` and single-line formatted currency totals (`whitespace-nowrap`).

## 2. Tax & Financial Profile Visibility Hardening

- **Sensitive Field Redaction:** Internal `admin_notes` and `approved_by_admin_id` remain excluded from partner Web and API v1 settlement responses (`OwnerFinancialController`, `OwnerSettlementController`).
- **Masked Bank Destination Disclosure:** Settlement detail responses expose `bank_account_masked` and `bank_ifsc` rather than raw account numbers, enabling partner payout verification without leaking full account numbers across API responses.
- **Financial Profile Edit Lock & Composition Scheme Parity:** Mobile `apps/mobile/app/(partner)/financial-profile/index.tsx` now handles `'active'` verified status styling, enforces `isLockedForEditing` once verified/locked, and includes the `Composition Scheme` toggle matching Web partner onboarding/profile behavior.
- **Agreement Filter Guard:** `OwnerSettlementController::agreements()` safely handles omitted/null `property_id` filters without dereferencing null `$property->id`.
