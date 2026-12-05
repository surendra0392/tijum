# CG-09 — Delivery Lease, Bounded Retry & Crash Recovery Architecture

## Transactional notification records

`notification_deliveries` holds the durable event ID and each recipient/channel delivery. Booking submission, confirmation, cancellation and expiry, payment status and exceptions, fulfillment, stay extensions, protection cases, relocations, provider-confirmed refund submission and completion, settlement approval, and transfer confirmation persist their delivery rows in the transaction that writes the business transition. Property verification events already in the dispatcher catalogue also use the transaction that updates the application.

The dispatcher preserves event templates, recipient scope, preferences, and per-delivery idempotency keys. A database error persisting a delivery propagates to the business transaction instead of silently committing an incomplete event. Rollback removes the rows and their queued callbacks. A post-commit callback submits only the job for each already-persisted eligible delivery. Failure to submit a job leaves the row available to the existing five-minute recovery scheduler. The scheduler redrives the same deliveries, and the worker's claim token fences out stale outcomes. External providers can still deliver more than once if a worker stops after the provider accepts an attempt and before TIJUM stores the outcome.

Razorpay refund submission remains outside the reservation transaction. The durable refund request precedes the provider call. The refund initiation notification records provider-confirmed submission and is written along with reconciliation of that provider response. Scheduled reminders use their existing time-based source records. Legacy account and partner onboarding mail uses Laravel's notification path and is outside the booking, financial, fulfillment and protection events covered by this correction.

## 1. Schema Enhancements
Migration: `database/migrations/2026_12_05_025745_add_delivery_lease_and_recovery_fields_to_notification_deliveries_table.php`
Added additive nullable columns & indexes to `notification_deliveries`:
- `claimed_at` (`timestamp`, indexed with `status` via `nd_status_claimed_idx`)
- `claim_token` (`string(64)`)
- `next_retry_at` (`timestamp`, indexed with `status` via `nd_status_retry_idx`)
- `metadata` (`json`)

## 2. Atomic Claiming & Stale-Worker Fencing (`SendNotificationDeliveryJob`)
1. Worker generates a UUID `claim_token` and atomically transitions only `Queued` or due `Retrying` rows matching `(status IN [Queued, Retrying] AND claim_token IS NULL/eligible)` into `Sending` with `claimed_at = now()` and incremented `attempts`.
2. Channel adapters (`PushNotificationChannel`, `EmailNotificationChannel`, `SmsGatewayManager`) write terminal/accepted states solely through `NotificationDelivery::applyOutcome(array $attributes)`.
3. `applyOutcome()` executes an atomic conditional `UPDATE ... WHERE id = ? AND status = 'sending' AND claim_token = ?`. If a worker stalls beyond the lease window and recovery reassigns the delivery, the stale worker's late write is rejected cleanly without corrupting the newer attempt.

## 3. Transient Error Classification & Bounded Retries
- Introduced `App\Exceptions\RetryableNotificationException` carrying `errorCode`, `errorDescription`, `provider`, and optional `retryAfterSeconds`.
- Async queue workers catching `RetryableNotificationException` (with attempts `< tries`) transition the delivery to `Retrying`, store `next_retry_at`, clear `claim_token`/`claimed_at`, and call `$this->release($delay)`.
- Permanent failures (invalid email/phone destinations, missing DLT template IDs, SMTP 5xx authentication/mailbox rejections, invalid tokens across all devices) mark `Failed` immediately without futile retries.
- Synchronous test execution (`QUEUE_CONNECTION=sync`) preserves immediate deterministic completion while honoring failure classification.

## 4. Automated Stale-Lease & Orphan Recovery
- Action: `App\Actions\Notifications\RecoverInterruptedNotificationDeliveries`
- Artisan Command: `tijum:recover-notification-deliveries` (`Isolatable`), scheduled every 5 minutes in `routes/console.php`.
- Transitions expired `Sending` leases (>300s) with stored `expo_tickets` directly to `Accepted` for receipt polling, marks attempt-exhausted rows `Failed` (`WORKER_INTERRUPTED_MAX_ATTEMPTS`), and requeues remaining stalled `Sending` and orphaned `Queued`/overdue `Retrying` deliveries cleanly.

## 5. Admin Operations Hardening (`AdminNotificationController`)
- Exposes `stuck_sending` metric (`status = Sending` and `claimed_at <= now()->subMinutes(5)`).
- Transactional `lockForUpdate()` `retry()` endpoint now safely recovers `Failed`, `Suppressed`, stale `Sending` (>5m), and orphaned `Queued` (>5m) deliveries back to `Queued` without artificially incrementing `attempts` during manual rescue.
