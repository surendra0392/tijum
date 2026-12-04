# 06 — Permanent Regression Suite Inventory

## 1. Suite Evolution (`b3557c2` -> `341b4f4`)

| Metric | Pre-Reconciliation (`b3557c2`) | Post-Reconciliation (`341b4f4`) | Delta |
|---|---|---|---|
| **Total tracked files in `tests/`** | `77` (`72` test classes + `5` support/base files) | **`172`** (`167` test classes + `5` support/base files) | **`+95`** files (`+94` adopted + `+1` new) |
| **PHPUnit SQLite CI execution** | Blocked in GH Actions by missing `CustomerPhone` & `ReservationTestHelpers::createCapturedPayment()` | **`983` tests (`951` passed, `32` MySQL-skipped, `11,040` assertions)** | **`0` failures** |
| **MySQL 8 Concurrency (`phpunit.mysql.xml.dist`)** | Failed `30/32` with `2` fatal `CustomerPhone` errors (exit `2`) | **`32/32` passed (`185` assertions, `0` skipped, `0` failures)** | **100% pass** |
| **Mobile test suite (`apps/mobile`)** | `216` tests across `85` suites | **`216` tests across `85` suites** | **100% pass** |

---

## 2. CI Independence & Scratch/Untracked Isolation

- `.github/workflows/tests.yml` runs `php vendor/bin/phpunit` (using `phpunit.xml`) and `php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped`.
- Zero references to `scratch/` or temporary local configs exist in CI configuration or committed tests.
- All `5` support/base files in `tests/` (`tests/TestCase.php`, `tests/Support/{Notification,Property,Reservation,Review}TestHelpers.php`) are tracked in Git.

---

## 3. MySQL Concurrency Suite Composition (`phpunit.mysql.xml.dist` — `8` Files / `32` Tests)

| Test File | Domain Covered | Clean-Checkout Status |
|---|---|---|
| `tests/Feature/Payments/MySqlPaymentConcurrencyTest.php` | Payment order/verification/refund InnoDB locking | Covered & Passed |
| `tests/Feature/Financial/MySqlSettlementConcurrencyTest.php` | Partner settlement creation/release locks | Covered & Passed |
| `tests/Feature/Financial/MySqlFinancialLedgerConcurrencyTest.php` | Ledger & refund reconciliation serialization | Covered & Passed |
| `tests/Feature/Security/MySqlCustomerRecoveryCodeConcurrencyTest.php` | 2FA recovery code atomic consumption (`CustomerPhone` fix) | Fixed & Passed |
| `tests/Feature/Reservations/MySqlReservationLockingTest.php` | Room-type lock wait contention | Covered & Passed |
| `tests/Feature/Reservations/MySqlInstantBookingConcurrencyTest.php` | Competing booking serialization | Covered & Passed |
| `tests/Feature/Protection/MySqlRelocationConcurrencyTest.php` | Relocation decision InnoDB row locking | Covered & Passed |
| `tests/Feature/Kyc/MySqlCustomerKycConcurrencyTest.php` | KYC session/webhook/revocation/expiry serialization | Covered & Passed |

*(All `32` SQLite-skipped tests in the main `phpunit.xml` run correspond `1:1` to the `32` tests verified under `phpunit.mysql.xml.dist --fail-on-skipped`.)*

---

## 4. Intentionally Excluded File (`1` Untracked File Retained)

- `tests/Feature/Performance/DatabaseBenchmarkTest.php`: Manual InnoDB benchmark (`25` iterations across `5` transaction paths) that skips under SQLite and overwrites `storage/benchmark_results.json`. Excluded from CI so unit/feature runs remain deterministic and side-effect-free; retained untracked in the workspace per non-destructive policy.
