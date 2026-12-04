# CG-08: Notifications, Reviews, Loyalty, and Analytics

**Document:** `docs/cg-08-stay-extension-modification/08_NOTIFICATIONS_REVIEWS_LOYALTY_AND_ANALYTICS.md`
**Primary Services:** `NotificationEventCatalogue`, `NotificationTemplateRegistry`, `EmailNotificationChannel`, `AdminNotificationTemplateController`, `ReviewEligibilityService`, `LoyaltyPointsService`, `PartnerAnalyticsService`, `PartnerReliabilityService`, `AdminDashboardMetricsService`

---

## 1. Multi-Channel Notifications (Catalogue Expanded to 62 Events)

Added 4 first-class notification events to `NotificationEventCatalogue`, `NotificationTemplateRegistry` (InApp + Email + Push), `EmailNotificationChannel` (structured extension detail rows: `Extension Reference`, `Extension Package`, `Previous Checkout Date`, `New Checkout Date`, `Added Stay Days`), and `AdminNotificationTemplateController` sample preview payloads:

| Event Key | Audience | Channels | Trigger Condition |
| --- | --- | --- | --- |
| `reservation.extension_confirmed` | Customer | InApp, Email (`TIJUM` branded), Push | `ConfirmStayExtension::confirmPaid()` confirms extension |
| `reservation.extension_expired` | Customer | InApp, Email (`TIJUM` branded), Push | `ReconcileExpiredExtensions` expires unpaid hold (`original dates intact`) |
| `reservation.extension_reconciliation_required` | Customer / Support | InApp, Email (`TIJUM` branded), Push | Late or conflicting capture routed to `RequiresReconciliation` |
| `partner.reservation_extension_confirmed` | Partner (`Owner`) | InApp, Email (`TIJUM` branded), Push | Confirmed extension informs partner of new effective checkout & room continuity |

**Audit Verification:** `CompleteNotificationAuditAndIntegrationTest` (`assertCount(62, $events)`) + `ServerSmtpEmailSystemTest` passed `23/23` (`2,140` assertions).

---

## 2. Review Eligibility & Loyalty Points Compatibility

- **Reviews (`ReviewEligibilityService`):** Customers may submit a verified stay review only after stay completion/checkout tied to `effectiveCheckoutDate()`, preventing premature "post-stay review" prompts on the original checkout date while the guest is still extended in-house. `AdminReviewController`, `OwnerReviewController`, `CustomerReviewController`, and `DashboardController` display effective checkout context consistently.
- **Scheduled Reminders (`SendScheduledNotificationRemindersCommand`):** Pre-checkout reminder dispatches evaluate `effectiveCheckoutDate()` so checkout reminders fire before the guest's actual extended checkout morning, never on the superseded original date.
- **Loyalty & Rewards (`LoyaltyPointsService`, `QualifyPendingRewardsCommand`):** Wait until the extended stay finishes cleanly without spurious expiry or double-crediting.

---

## 3. Partner & Admin Analytics Integrity (CG-07 Compatibility)

- **Revenue Without Booking Count Inflation (`PartnerAnalyticsService`):** Confirmed stay extensions add directly to realized partner gross accommodation revenue and net payable analytics for the property/period, **without** counting an extension as a separate reservation or inflating confirmed booking counts (`confirmedBookings` remains `1` per stay while gross revenue includes `base + confirmed extensions`).
- **Admin Operations & Reliability (`AdminDashboardMetricsService`, `AdminOperationsQueueService`, `PartnerReliabilityService`):** Due check-ins/check-outs queues (`AdminCheckInController`, `AdminCheckOutController`, `OwnerFrontDeskController`) and dashboard operational widgets evaluate `effectiveCheckoutDate()` and surface extended badges (`Extended (+Nd)`) alongside original checkout metadata.
