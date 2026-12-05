# CG-09 — Automated & MySQL 8 Concurrency Test Report

## 1. Backend SQLite Regression Suite (Clean Checkout `D:\tijum-ci-verify`)
- Command: `php vendor/bin/phpunit --no-progress`
- Scope: Complete backend test suite including transactional notification durability (`NotificationDispatcherTest`, `CompleteNotificationAuditAndIntegrationTest`, `Cg09NotificationHardeningTest`, `AutomaticBookingConfirmationTest`, `ReservationFulfillmentTest`, `Cg08StayExtensionWorkflowTest`) and `NotificationAndDeviceApiTest`.
- **Observed Result:** `1,065` total tests, **`1,016` passed**, **`49` skipped** (MySQL-only concurrency tests under SQLite), **`12,321` assertions**, **`0` failures**, **`0` errors**.

## 2. Real MySQL 8 Concurrency Suite (`phpunit.mysql.xml.dist`)
- Command: `php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped --no-progress` (against clean `migrate:fresh` on local MySQL 8 `tijum_ci_test`).
- Includes `tests/Feature/Notifications/MySqlNotificationConcurrencyTest.php` (`test_mysql_notification_visibility_and_queue_failure_follow_the_business_commit`, single-winner claiming, stale claim-token `applyOutcome()` fencing, idempotent stale-lease recovery, cross-role installation ID reassignment, `Delivered`/`Read` unread counter accuracy).
- **Observed Result:** **`49 / 49` tests passed**, **`272` assertions**, **`0` skipped**, **`0` failures**, **`0` errors**.

## 3. Code Quality, Static Analysis, Security Audit & Mobile Automated Suite
- **Laravel Pint (`composer run lint:check`):** `passed`.
- **PHPStan (`composer run types:check`):** `passed`, **`0` errors**.
- **Composer Security Audit (`composer audit`):** `No security vulnerability advisories found.`
- **Root TypeScript (`npm run types:check`) & Production Bundle (`npm run build` / `vp build`):** `passed` (`2,729` modules transformed cleanly after `php artisan wayfinder:generate --with-form --no-interaction`).
- **Mobile TypeScript (`apps/mobile/npm run types:check`):** `passed`, `0` errors.
- **Mobile ESLint (`apps/mobile/npm run lint`):** `passed`, **`0` errors, `0` warnings**.
- **Mobile Test Suite (`apps/mobile/npm test`):** **`236 / 236` tests passed across `89` suites**.
