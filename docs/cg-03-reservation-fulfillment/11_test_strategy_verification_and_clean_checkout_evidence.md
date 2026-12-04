# CG-03 — Test Strategy, Verification Matrix & Clean-Checkout Evidence

## 1. Test Coverage Architecture

1. **Feature & Integration Tests (`tests/Feature/Reservations/ReservationFulfillmentTest.php`):**
   - Check-in preconditions: rejects unpaid, unallocated, pre-`09:00` IST unapproved stays, and pre-`07:00` IST early arrivals; enforces `approveEarlyCheckIn()` without auto-checking-in; validates `Idempotency-Key` replay deduplication.
   - Check-out & Early Departure: requires prior check-in; classifies `scheduled_departure`, `early_departure` (recording `departure_reason`), and `delayed_departure`; verifies original stay dates, total price, and booked quantity remain immutable.
   - Cancellation Mutual Exclusion: proves Customer and Owner cancellation routes, policies, and API resources reject cancellation once checked in, checked out, or marked no-show.
   - No-Show & Dispute Mechanics: enforces earliest no-show timing (`scheduledCheckIn + graceHours`), releases active room allocations while preserving history (`status = released`), excludes `no_show` from `SettlementCalculationService`, permits Customer `CaseCategory::FulfillmentDispute` tickets, and blocks review eligibility **only** once admin confirms no-show (`no_show_confirmed_at !== null`).
   - Admin Audit & Settlement Reversal Lock: exercises `adminCorrectFulfillment` overrides/flags/confirmations, verifies `ReservationFulfillmentEvent` throws `LogicException` on mutation/deletion, and proves `reverse_check_out` is blocked once a `PartnerSettlement` item exists.
   - Legacy Stay Compatibility & Room Privacy: verifies historical stays with `fulfillment_status = null` remain eligible for payout settlement and customer payloads omit `allocated_rooms`, `room_history`, `allocations`, `primary_room_number`, and internal reception notes.
   - Scheduled Reminders: proves `tijum:send-notification-reminders` dispatches `partner.fulfillment_overdue_alert` without auto-mutating fulfillment state.

2. **MySQL 8 Locking & Concurrency Suite (`tests/Feature/Reservations/MySqlReservationFulfillmentConcurrencyTest.php`):**
   - Registered in `phpunit.mysql.xml.dist` alongside the existing concurrency suites (36 total tests across 9 suites).
   - Verifies InnoDB `FOR UPDATE` row lock contention (`innodb_lock_wait_timeout = 1`), idempotency key unique index deduplication, check-in vs cancellation race exclusion, no-show vs check-in race serialization, and checkout reversal settlement lock under MySQL transactional isolation.

3. **Mobile Unit Suite (`apps/mobile/__tests__/reservationFulfillment.test.ts`):**
   - Tests `canCancelReservation()`, `resolveFulfillmentBadge()`, and `formatIstDateTime()` across Node test runner (`219` tests across `85` suites).

## 2. Independent Clean-Checkout Verification (`D:\tijum-ci-verify` at SHA `a02901690ee2e619e97803d8896acf9383338953`)

Executed in a freshly cloned detached checkout at `D:\tijum-ci-verify` with fresh `composer install`, `npm ci`, and isolated `tijum_test` MySQL 8 schema:

| Gate | Command / Scope | Observed Result |
| --- | --- | --- |
| Composer Security | `composer audit` (verified on main prior to commit) | **Passed** — No security vulnerability advisories found |
| PHP Formatter | `php vendor/bin/pint --test --format agent` | **Passed** |
| PHP Static Analysis | `composer run types:check` (`phpstan analyse`) | **Passed** (`errors: 0`) |
| Web Vite + Wayfinder Build | `npm run build` (`vp build`) | **Passed** (`2721` modules transformed) |
| Web Linter | `npx vp lint resources/js` | **Passed** (`0` warnings, `0` errors across `334` files) |
| Web TypeScript | `npm run types:check` (`tsc --noEmit`) | **Passed** (`0` errors) |
| Full Backend Suite (SQLite) | `php vendor/bin/phpunit` | **Passed** (`tests: 998, passed: 962, skipped: 36 [MySQL-only concurrency tests], assertions: 11374`) |
| MySQL 8 Concurrency Suite | `migrate:fresh` + `phpunit.mysql.xml.dist --fail-on-skipped` (`tijum_test`) | **Passed** (`tests: 36, passed: 36, assertions: 196, skipped: 0, duration_ms: 69227`) |
| Mobile Types, ESLint, Unit Tests | `npm ci`, `npm run types:check`, `npm run lint`, `npm test` | **Passed** (`219/219` passing tests, `0` warnings, `0` errors) |
| Expo Web Export | `npx expo export --platform web` | **Passed** (`2529` modules bundled) |
| Browser QA | Synthetic desktop (`1440x900`) & mobile (`390x844`) checks via isolated QA SQLite server | **Passed** — `0` console/page/HTTP errors; responsive mobile badge & dropdown fixes applied & rebuilt in `a1832c8` |

Note: The difference between local working-tree SQLite PHPUnit count (`999`) and clean-checkout SQLite count (`998`) is strictly the pre-existing untracked local file `tests/Feature/Performance/DatabaseBenchmarkTest.php` (`1` test), intentionally excluded from Git commits per instructions. All temporary QA files and `D:\tijum-ci-verify` were removed cleanly after verification.
