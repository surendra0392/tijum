# CG-09 — Notification Event Catalogue, Templates & Dispatch Routing

## 1. Catalogue & Template Inventory
- **Notification Event Catalogue (`App\Services\Notifications\NotificationEventCatalogue`):** `62` registered event definitions (`42` customer, `13` partner, `7` admin).
- **Template Registry (`App\Services\Notifications\Templates\NotificationTemplateRegistry`):** `173` `TemplateDefinition` records (expanded in CG-09 with 4 privacy-preserving push templates: `kyc.completed.push`, `kyc.failed.push`, `kyc.reverification_requested.push`, `kyc.revoked.push`).
- **Standalone Laravel Notification Classes (`app/Notifications/`):** `15` classes covering password resets, email verification, and Partner/Property application workflows.

## 2. Transactional `DB::afterCommit()` & Workflow Additions
- **Reservations (`CreateReservation`, `ReservationLifecycle`):** Notification dispatches (`reservation.submitted`, `reservation.payment_expired`, `reservation.cancelled`, `partner.reservation_cancelled`) are deferred via `DB::afterCommit()` so rolled-back database transactions never enqueue phantom messages.
- **Protection & Relocation (`CreateRelocationOffer`, `ProcessRelocationDecision`):** Dispatch customer grievance updates (`grievance.status_updated`, `grievance.resolved`) and partner booking impact notices (`partner.reservation_confirmed`, `partner.reservation_cancelled`) safely after commit.
- **Customer Digital KYC (`CustomerKycOrchestrator`):** Ensures `$variables['action_url'] ??= route('customer.kyc.index');` before rendering KYC notification templates, keeping all CG-01 KYC flags strictly disabled (`CUSTOMER_KYC_ENABLED=false`).
- **Scheduled Reminders (`SendScheduledNotificationRemindersCommand`):** Implements `Illuminate\Contracts\Console\Isolatable` to prevent overlapping scheduler executions; SLA escalation warnings cover `Acknowledged`, `RelocationOffered`, and `RefundReview` cases ordered deterministically by `sla_due_at`.

## 3. Booking Model Integrity
Verification confirmed **0** active partner booking approval gates. Partner notifications and dashboard controls reflect TIJUM's direct instant-confirmation model (operational arrival reminders, stay confirmations, cancellations, and post-confirmation early check-in operational handling).
