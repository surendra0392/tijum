# CG-08: Settlements, Refunds, and Financial Reconciliation

**Document:** `docs/cg-08-stay-extension-modification/07_SETTLEMENTS_REFUNDS_AND_FINANCIAL_RECONCILIATION.md`
**Primary Classes:** `SettlementCalculationService`, `CreatePartnerSettlement`, `ApprovePartnerSettlement`, `UpdatePartnerSettlementTransferStatus`, `FinancialReconciliationService`, `PartnerSettlementItem`, `SettlementItemType`

---

## 1. Per-Extension Settlement Items (1:1 Separation)

Extended stays must settle accurately without re-settling the original booking or dropping additional extension revenue:

1. **New Enum Case (`App\Enums\SettlementItemType`):** `StayExtensionPayable` (`'stay_extension_payable'`).
2. **Additive Settlement Discovery (`SettlementCalculationService`, `CreatePartnerSettlement`):**
   - Queries eligible confirmed reservations using `effectiveCheckoutDate()` (hold-interval timing anchored cleanly to completed stay periods) AND collects:
     - Unsettled base reservation payable -> item type `'base_stay_payable'` / existing item type (`transfer_key = 'base'`) referencing `reservation_id` (`reservation_extension_id = null`).
     - Each confirmed, unsettled `ReservationExtension` -> distinct `PartnerSettlementItem` of type `SettlementItemType::StayExtensionPayable` (`reservation_extension_id = $ext->id`, commission/GST/TDS/net amounts taken directly from the extension's immutable snapshot).
   - **Verified Case:** In `Cg08StayExtensionWorkflowTest::test_downstream_fulfillment_reviews_settlements_route_transfers_and_cg07_analytics()`, a base stay (`₹2,400`) + confirmed daily extension (`₹1,200`) settled into a single `PartnerSettlement` containing **2 distinct `PartnerSettlementItem` rows** (base net `₹2,116.80`, extension net `₹1,058.40`, total `₹3,175.20`).
3. **No Double-Settlement Under Concurrency (`test_c6`):** Under MySQL 8 InnoDB row locks on `Reservation`, `ReservationExtension`, and `PartnerSettlement`, concurrent `CreatePartnerSettlement` executions cannot emit duplicate settlement items for the same `reservation_extension_id`.

---

## 2. Razorpay Route Transfers (1:1 Payment-to-Transfer)

Razorpay Route transfers bind strictly 1:1 to their source gateway payment:
- Base stay item sources its transfer from the `InitialBooking` `gateway_payment_id` (`transfer_key = 'base'`).
- Each `StayExtensionPayable` item sources its transfer from that specific extension's captured `StayExtension` `gateway_payment_id` (`transfer_key = 'ext:' . $ext->id`).
- Verified in workflow test: releasing a 2-item settlement dispatched 2 separate HTTP `/v1/payments/*/transfers` API calls against the two distinct `pay_*` IDs and persisted 2 `ProviderTransfer` rows (`ApprovePartnerSettlement` + `ReleasePartnerSettlement` + `UpdatePartnerSettlementTransferStatus`).

---

## 3. Financial Reconciliation & Refunds

- **`FinancialReconciliationService`:** Reconciles captured initial payments and captured extension payments separately via `payment_purpose` and sums `combinedTotalAmountMinor()` + extension net payables across settlement ledgers without false variance alerts.
- **Separate Payment Refunds & Quarantine Isolation (`AdminPaymentController`, `ReconcilePaymentRefund`, `AuditAndRepairRefundJournals`, `AdminOperationsQueueService`):**
  - Each captured transaction (`InitialBooking` or `StayExtension`) retains its own `ReservationPayment` ID, `refundable_balance_minor`, and refund trail (`ReservationRefund`).
  - `hasPostSettlementConflict()` and `AuditAndRepairRefundJournals` scope settlement conflict checks by `payment_purpose`: refunding a late/unfulfillable `StayExtension` payment checks only `reservation_payment_id` and `reservation_extension_id`, preventing settled base-booking payouts from falsely quarantining an unsettled extension refund (`post_settlement_refund`), while unsettled base-refunded reservations still permit valid `StayExtensionPayable` settlement creation (`SettlementCalculationService`).
  - `AdminOperationsQueueService::getPaymentOperationsQueue()` surfaces captured `StayExtension` payments tied to `RequiresReconciliation` holds (`type = 'extension_reconciliation'`) directly to Admin Payment Operations alongside alert banners on `/admin/payments`, `/admin/payments/{id}`, and `/admin/reservations/{ref}`, auto-linking matching open `RefundReview` `CustomerProtectionCase` IDs during refund execution.
- **Payout Protection:** Extensions flagged `RequiresReconciliation` (`requires_refund_review = true`) never generate payable partner settlement items and block partner settlement payouts until resolved via standard full refund reconciliation.
