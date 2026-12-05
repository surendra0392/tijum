# CG-09 — Notification Event Catalogue, Templates & Dispatch Routing

## 1. Catalogue & Template Inventory
- **Notification Event Catalogue (`App\Services\Notifications\NotificationEventCatalogue`):** `63` registered event definitions (`43` customer, `13` partner, `7` admin), including `reservation.early_check_in_approved`.
- **Template Registry (`App\Services\Notifications\Templates\NotificationTemplateRegistry`):** `174` `TemplateDefinition` records (expanded in CG-09 with 4 privacy-preserving push templates — `kyc.completed.push`, `kyc.failed.push`, `kyc.reverification_requested.push`, `kyc.revoked.push` — plus `customer.reservation.early_check_in_approved.in_app`).
- **Standalone Laravel Notification Classes (`app/Notifications/`):** `15` classes covering password resets, email verification, and Partner/Property application workflows.

## 2. Transactional Persistence & Post-Commit Queue Dispatch
- **Reservations, Payments, Extensions, Fulfillment & Financial Workflows (`CreateReservation`, `ReservationLifecycle`, `ConfirmStayExtension`, `ReservationFulfillmentService`, `ReconcilePaymentRefund`, `ReconcileExpiredExtensions`, `ProcessWebhookEvent`, `ApprovePartnerSettlement`, `ReconcilePartnerTransfer`, `CreateProtectionCase`, `CreateRelocationOffer`, `ProcessRelocationDecision`, `UpdateCaseStatus`, `AddCaseMessage`):** Persist `NotificationDelivery` rows atomically within the business `DB::transaction()` via `NotificationDispatcher::dispatch()`, then submit `SendNotificationDeliveryJob` strictly after commit through `NotificationDelivery::enqueueAfterCommit()`. Business rollback discards uncommitted notification records; post-commit queue submission failures leave durable `Queued` records recoverable by `tijum:recover-notification-deliveries`.
- **Customer Digital KYC (`CustomerKycOrchestrator`):** Ensures `$variables['action_url'] ??= route('customer.kyc.index');` before rendering KYC notification templates, keeping all CG-01 KYC flags strictly disabled (`CUSTOMER_KYC_ENABLED=false`).
- **Scheduled Reminders (`SendScheduledNotificationRemindersCommand`):** Implements `Illuminate\Contracts\Console\Isolatable` to prevent overlapping scheduler executions; SLA escalation warnings cover `Acknowledged`, `RelocationOffered`, and `RefundReview` cases ordered deterministically by `sla_due_at`.

## 3. Booking Model Integrity
Verification confirmed **0** active partner booking approval gates. Partner notifications and dashboard controls reflect TIJUM's direct instant-confirmation model (operational arrival reminders, stay confirmations, cancellations, and post-confirmation early check-in operational handling).
