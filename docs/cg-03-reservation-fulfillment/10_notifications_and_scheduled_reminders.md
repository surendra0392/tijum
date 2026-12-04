# CG-03 — Notifications & Scheduled Reminders

## 1. Event Catalogue Expansion (`NotificationEventCatalogue.php`)

Expanded the catalogue from `52` to `58` registered transactional/operational events:
1. `reservation.checked_in` (Customer · In-App, Email, Push) — actual IST check-in confirmation.
2. `reservation.checked_out` (Customer · In-App, Email, Push) — checkout & early departure confirmation.
3. `reservation.no_show_reported` (Customer · In-App, Email, Push) — transparent no-show alert with reason and dispute path.
4. `reservation.fulfillment_corrected` (Customer · In-App, Email) — admin fulfillment record update notice.
5. `partner.fulfillment_overdue_alert` (Partner · In-App, Email, Push) — overdue arrival/departure operational reminder.
6. `admin.fulfillment_review_required` (Admin · In-App, Email) — administrative queue alert for reported no-shows/review holds.

## 2. Template Registry & Admin Preview (`NotificationTemplateRegistry.php`, `AdminNotificationTemplateController.php`)

- Registered 17 new Email, In-App, and Push templates across the 6 events using approved template variables (`actual_check_in_at`, `actual_checkout_at`, `departure_type`, `no_show_reason`, `correction_summary`, `overdue_type`, `overdue_since`).
- Updated `AdminNotificationTemplateController` sample preview dataset and `CompleteNotificationAuditAndIntegrationTest` (`assertCount(58, $events)`) verifying zero unresolved `{placeholder}` tokens across all 58 events.

## 3. Scheduled Reminders Command (`SendScheduledNotificationRemindersCommand.php`)

- Added `sendOverdueFulfillmentAlerts()` to `tijum:send-notification-reminders` (`Asia/Kolkata` clock).
- Queries confirmed un-checked-in overdue arrivals (check-in window past, not marked no-show) and overdue in-house departures past `scheduledCheckOutAt`.
- Strictly **non-mutating**: dispatches daily idempotent alerts (`partner.fulfillment_overdue_alert`) to the property partner without ever auto-checking-in, auto-checking-out, or auto-declaring no-show.
- Verified in `ReservationFulfillmentTest::test_overdue_scheduled_command_alerts_partners_without_mutating_fulfillment_state()`.
