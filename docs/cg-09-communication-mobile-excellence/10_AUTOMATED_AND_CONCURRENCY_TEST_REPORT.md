# CG-09 — Automated & MySQL 8 Concurrency Test Report

## 1. Backend SQLite Regression Suite
- Command: `php vendor/bin/phpunit`
- Scope: Full backend application test suite (`177` tracked test files; includes `tests/Feature/Notifications/Cg09NotificationHardeningTest.php` and expanded `tests/Feature/Api/V1/NotificationAndDeviceApiTest.php`).
- **Observed Result:** `1,055` total tests, **`1,007` passed**, **`48` skipped** (the MySQL-only concurrency tests under SQLite), **`12,182` assertions**, **`0` failures**, **`0` errors**.
- CG-09 focused verification run (`Cg09NotificationHardeningTest.php` + `NotificationAndDeviceApiTest.php`): **`20 / 20` passed (`148` assertions)**.

## 2. Real MySQL 8 Concurrency Suite (`phpunit.mysql.xml.dist`)
- Command: `php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped` (against clean `migrate:fresh` on local MySQL 8 `tijum_ci_test`).
- Added `tests/Feature/Notifications/MySqlNotificationConcurrencyTest.php` to `phpunit.mysql.xml.dist`.
- **Observed Result:** **`47 / 47` tests passed**, **`258` assertions**, **`0` skipped**, **`0` failures**, **`0` errors**.
- Covers single-winner delivery claiming, stale claim-token `applyOutcome()` fencing, idempotent stale-lease recovery, cross-role installation ID device reassignment, and `Delivered`/`Read` unread counter accuracy alongside all prior CG-01..CG-08 MySQL suites.

## 3. Code Quality, Static Analysis & Mobile Automated Suite
- **Laravel Pint (`composer run lint:check`):** `passed`.
- **PHPStan (`composer run types:check`):** `passed`, **`0` errors**.
- **Root TypeScript (`npm run types:check`) & Production Bundle (`npm run build` / `vp build`):** `passed` (`2,726` modules transformed cleanly with Wayfinder generation).
- **Mobile TypeScript (`apps/mobile/npm run types:check`):** `passed`, `0` errors.
- **Mobile ESLint (`apps/mobile/npm run lint`):** `passed`, **`0` errors, `0` warnings**.
- **Mobile Test Suite (`apps/mobile/npm test`):** **`236 / 236` tests passed across `89` suites** (including `cg09ReliabilityHardening.test.ts` covering persistent installation ID, payment continuation TTL/clear, offline unregister queue, deep-link validation with `intendedRoute`, Razorpay theme/notes passthrough, and `app.json` + property upload contracts).
