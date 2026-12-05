# CG-08: Payment, Expiry, Webhook, and Reconciliation

**Document:** `docs/cg-08-stay-extension-modification/05_PAYMENT_EXPIRY_WEBHOOK_AND_RECONCILIATION.md`
**Primary Actions:** `InitiateExtensionPaymentOrder`, `VerifyExtensionCheckoutPayment`, `RecordCapturedPayment`, `ReconcileExpiredExtensions`, `ConfirmStayExtension`, `CancelStayExtension`

---

## 1. Purpose-Scoped Payment Isolation

`ReservationPayment` now distinguishes initial stay payments from extension payments cleanly:
- `payment_purpose`: `PaymentPurpose::InitialBooking` (`'initial_booking'`) vs. `PaymentPurpose::StayExtension` (`'stay_extension'`).
- `reservation_extension_id`: nullable foreign key (`restrictOnDelete`) linking extension payments directly to `reservation_extensions.id`.

### Order Initiation (`InitiateExtensionPaymentOrder::execute()`)
1. **Zero-Outer-Transaction Invariant:** Enforces `DB::transactionLevel() === 0` prior to dispatching Razorpay API requests so gateway network timeouts cannot hold InnoDB locks open or roll back order claims.
2. **Idempotency & Existing Order Reuse:** Checks for an active created order on the same extension and returns the existing Razorpay checkout payload cleanly without creating duplicate gateway orders.
3. **`temp_*` Order Claim Pattern:** Inside a short `DB::transaction()`, locks the `ReservationExtension` and `Reservation`, verifies the extension is still an active non-expired `AwaitingPayment` hold (`payment_deadline_at > now()`), persists a `temp_` `ReservationPayment` row with `payment_purpose = StayExtension`, commits, creates the Razorpay order (`receipt = $extension->extension_reference`, `notes[payment_purpose = stay_extension]`, `notes[extension_reference]`), and updates the claimed row with `gateway_order_id`.

---

## 2. Synchronous Checkout Verification & Webhook Idempotency

Both interactive verification (`VerifyExtensionCheckoutPayment::execute()`) and asynchronous Razorpay webhooks (`RecordCapturedPayment::execute()`) converge identically onto `ConfirmStayExtension::confirmPaid()`:
1. **Signature & Purpose Verification:**
   - Checkout verification verifies Razorpay HMAC (`razorpay_order_id`, `razorpay_payment_id`, `razorpay_signature`) and ensures `$payment->payment_purpose === PaymentPurpose::StayExtension`.
   - Initial booking controllers/actions (`InitiatePaymentOrder`, `Api\V1\Customer\CustomerPaymentController::status()`) explicitly scope queries to `PaymentPurpose::InitialBooking->value` so extension transactions never contaminate initial payment endpoints.
2. **Double-Execution Idempotency:** Under `lockForUpdate()`, if the extension is already `Confirmed` (`$payment->isCaptured()`), `ConfirmStayExtension::confirmPaid()` returns the confirmed extension immediately without incrementing `confirmed_extensions_count`, `confirmed_extension_days`, or `extended_total_amount_minor` twice.
3. **Gateway-Verified Concurrent Race (`test_c3`):** Verified under MySQL 8 `tijum_ci_test`: simultaneous checkout verify + webhook capture confirm the extension **once** with exact additive counters.

---

## 3. Hold Expiry vs. Captured Payment Recovery

### Hold Window (`15` Minutes)
- `CreateStayExtension` sets `payment_deadline_at = now()->addMinutes($expiryMinutes)` (`PlatformSetting::get('timings.checkout_expiry_minutes') ?? config('tijum.payments.checkout_expiry_minutes', 15)`).
- `ExpireUnpaidReservationsCommand` executes `ReconcileExpiredExtensions::execute()` alongside reservation expiry.

### Late-Capture Protection (`captured_at > payment_deadline_at`)
1. `ReconcileExpiredExtensions::execute()` checks gateway state (`RazorpayGateway`) before expiring any overdue `AwaitingPayment` extension:
   - If the gateway shows a **captured payment**, it delegates to `RecordCapturedPayment` -> `ConfirmStayExtension::confirmPaid()` instead of dropping paid customer funds.
   - Inside `ConfirmStayExtension::confirmPaid()`, when `$capturedAt->greaterThan($lockedExtension->payment_deadline_at)` (i.e., post-deadline late capture), it transitions the extension to `ReservationExtensionStatus::RequiresReconciliation` (`requires_refund_review = true`, `failure_reason` set), sends `reservation.extension_reconciliation_required`, and **leaves the original stay dates intact** so unheld rooms cannot be silently double-booked.
   - Conversely, if the gateway captured **prior** to `payment_deadline_at` and cron/webhook simply arrived slightly late, `ConfirmStayExtension::confirmPaid()` still confirms the extension normally when the room window remains valid.
   - When `ReconcilePaymentRefund::apply()` processes a full refund of a `StayExtension` payment (including `RequiresReconciliation` late-captured holds), it clears `ReservationExtension.requires_refund_review`, resolves `RequiresReconciliation` to `Expired` (if expired) or `Cancelled`, resolves matching open `PaymentProblem` / `RefundReview` `CustomerProtectionCase` records, and clears `Reservation.requires_refund_review` once no other unresolved extension, quarantine, failed refund, or unrefunded cancelled payment remains.
2. Verified by `Cg08StayExtensionWorkflowTest::test_extension_expiry_job_expires_unpaid_hold_and_preserves_original_stay()`, `test_extension_webhook_idempotency_and_late_capture_reconciliation()`, `test_reconciliation_refund_resolves_hold_without_false_quarantine_and_settled_refunded_base_allows_extension_settlement()`, and MySQL concurrency tests `test_c5` and `test_c7`.
3. Queue worker safety (`SendNotificationDeliveryJob::handle()`): transitions deliveries atomically via conditional SQL `whereIn('status', [Queued, Retrying])->update(['status' => Sending, 'attempts' => DB::raw('attempts + 1')])` inside a transaction so duplicate queued/retried jobs cannot double-send extension emails/notifications.
