# CG-03 — Test Strategy, Verification Matrix & Clean-Checkout Evidence

## 1. Test Coverage Architecture

1. **Feature & Integration Tests (`tests/Feature/Reservations/ReservationFulfillmentTest.php`):**
   - Check-in preconditions: rejects unpaid, unallocated, pre-`09:00` IST unapproved stays, and pre-`07:00` IST early arrivals; enforces `approveEarlyCheckIn()` without auto-checking-in; validates `Idempotency-Key` replay deduplication.
   - Check-out & Early Departure: requires prior check-in; classifies `scheduled_departure`, `early_departure` (recording `departure_reason`), and `delayed_departure`; verifies original stay dates, total price, and booked quantity remain immutable.
   - Cancellation Mutual Exclusion: proves Customer and Owner cancellation routes, policies, and API resources reject cancellation once checked in, checked out, or marked no-show.
   - No-Show Room Protection, Settlement Hold & Dispute Mechanics: enforces earliest no-show timing (`scheduledCheckIn + graceHours`, zero arbitrary penalty/auto-cancel), preserves physical room allocations and stay capacity on unconfirmed partner `reportNoShow` (blocking competing room allocations), keeps original allocation intact upon `overturn_no_show`, releases active allocation while preserving history **only** on admin `confirm_no_show`, excludes `no_show` / `review_required` / `checked_in` overdue-checkout stays from `SettlementCalculationService` + `ApprovePartnerSettlement` + `ReleasePartnerSettlement` until resolved, preserves legacy `null` settlement eligibility, and blocks review eligibility **only** once admin confirms no-show (`no_show_confirmed_at !== null`).
   - Customer Rights Continuity: proves Web + API v1 `refund_request`, `fulfillment_dispute`, and `food_not_provided` protection cases, support tickets (`support.tickets.store`), and relocations remain accessible across `checked_in`, `checked_out` (early departure), and `no_show` states while ordinary cancellation stays disabled.
   - Admin Audit, Authorization & Settlement Reversal Lock: proves `CustomerSupport` and `Finance` roles get `403` on `admin.reservations.fulfillment.correct`, enforces >=10 char reason validation, verifies `ReservationFulfillmentEvent` stores `previous` & `resulting` snapshots and throws `LogicException` on mutation/deletion, and proves `reverse_check_out` is blocked once a `PartnerSettlement` item exists.
   - Scheduled Reminders: proves `tijum:send-notification-reminders` dispatches `partner.fulfillment_overdue_alert` without auto-mutating fulfillment state.

2. **MySQL 8 Locking & Concurrency Suite (`tests/Feature/Reservations/MySqlReservationFulfillmentConcurrencyTest.php`):**
   - Registered in `phpunit.mysql.xml.dist` alongside the existing concurrency suites (`37` total tests across `9` suites).
   - Verifies InnoDB `FOR UPDATE` row lock contention (`innodb_lock_wait_timeout = 1`), idempotency key unique index deduplication, check-in vs cancellation race exclusion, partner no-show room allocation protection against concurrent competing `SaveReservationAllocations`, `overturn_no_show` preserving original allocation, `confirm_no_show` releasing active allocation while preserving history, and checkout reversal settlement lock under MySQL transactional isolation.

3. **Mobile Unit Suite (`apps/mobile/__tests__/reservationFulfillment.test.ts`):**
   - Tests `canCancelReservation()`, `resolveFulfillmentBadge()`, and `formatIstDateTime()` across Node test runner (`219` tests across `85` suites).

## 2. Independent Clean-Checkout Verification (`D:\tijum-ci-verify` at SHA `f698818c241f62d324ec1b39b3518395dab85051`)

Executed in a freshly cloned detached checkout at `D:\tijum-ci-verify` with fresh `composer install`, `npm ci`, and isolated `tijum_test` MySQL 8 schema:

| Gate | Command / Scope | Observed Result |
| --- | --- | --- |
| PHP Formatter | `composer run lint:check` (`pint --test`) | **Passed** |
| PHP Static Analysis | `composer run types:check` (`phpstan analyse`) | **Passed** (`errors: 0`) |
| Full Backend Suite (SQLite) | `php vendor/bin/phpunit` | **Passed** (`tests: 1003, passed: 966, skipped: 37 [MySQL-only], assertions: 11433`) |
| Web TypeScript & Vite + Wayfinder Build | `wayfinder:generate`, `npm run types:check`, `npm run build` | **Passed** (`0` TS errors, `2721` modules transformed) |
| Web Linter (local workspace) | `npx vp lint resources/js` | **Passed** (`0` warnings, `0` errors across `334` files) |
| MySQL 8 Concurrency Suite | `migrate:fresh` + `phpunit.mysql.xml.dist --fail-on-skipped` (`tijum_test`) | **Passed** (`tests: 37, passed: 37, skipped: 0, assertions: 205, duration_ms: 72597`) |
| Mobile Types, ESLint, Unit Tests | `npm ci`, `npm run types:check`, `npm run lint`, `npm test` | **Passed** (`219/219` passing tests, `0` warnings, `0` errors) |
| Expo Web Export | `npx expo export --platform web` | **Passed** (`2529` modules bundled) |
| Interactive Admin Browser QA | Authenticated Operations & CustomerSupport 2FA flows on `127.0.0.1:8099` (`qa-admin.sqlite`) + HTTP `403` POST check | **Passed** — `0` console/page errors; overturn preserves `Room 101`, confirm releases `Room 102`, settlement blocks reversal alert, unauthorized role read-only & `403` |

Note: The difference between local working-tree SQLite PHPUnit count (`1004`) and clean-checkout SQLite count (`1003`) is strictly the pre-existing untracked local file `tests/Feature/Performance/DatabaseBenchmarkTest.php` (`1` test), intentionally excluded from Git commits per instructions. All temporary QA files and `D:\tijum-ci-verify` were removed cleanly after verification.
