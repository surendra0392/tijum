# 03 — Backend & MySQL CI Failure Analysis (`b3557c2`)

## 1. GitHub Actions Workflow Run `#47204581476` Summary

Triggered on commit `b3557c27f96d17c44da4f7560b3513382920edcb` (`origin/main`):

| Job ID | Job Name | Conclusion | Failing Step | Annotated Root Cause |
|---|---|---|---|---|
| `144605130272` | `mobile` | **SUCCESS** | — | Passed ESLint, `tsc --noEmit`, and `216/216` tests (`apps/mobile/metro.config.cjs` and 4 screen updates were untracked/modified locally and not yet committed). |
| `144605131591` | `backend-and-web` | **FAILURE** | Step 7 (`Run composer run types:check`) | **Exit code `1`**, `3` PHPStan errors: missing class `App\Support\CustomerPhone` referenced by `CustomerAuthController.php` (`L42`, `L129`) and `CustomerProfileController.php` (`L41`). Blocked before PHPUnit and Vite steps executed. |
| `144605130786` | `mysql-concurrency` | **FAILURE** | Step 7 (`Run php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped`) | **Exit code `2`** (PHP fatal error / PHPUnit runtime error on clean checkout). |

---

## 2. Exact Clean-Checkout Reproduction of `b3557c2`

Because unauthenticated GitHub REST API requests return HTTP `403` for raw step logs, `b3557c2` was checked out into an isolated detached Git worktree with fresh `composer install --no-interaction --prefer-dist --no-progress` and executed against local MySQL 8.0.46 (`tijum_test`) using `.github/workflows/tests.yml`'s exact command:

```text
php artisan migrate:fresh --force --no-interaction
php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped
```

### Observed Clean-Checkout MySQL Failure (`b3557c2`)
- **Result:** `32` tests, `30` passed, **`2` errors**, exit code **`2`**.
- **Failing Tests:**
  1. `Tests\Feature\Security\MySqlCustomerRecoveryCodeConcurrencyTest::test_concurrent_mobile_logins_with_same_recovery_code_across_two_mysql_connections_issue_at_most_one_token` (`L118`)
  2. `Tests\Feature\Security\MySqlCustomerRecoveryCodeConcurrencyTest::test_recovery_code_consumption_acquires_innodb_row_lock_before_issuing_token_and_preserves_sequential_and_totp_logins` (`L216`)
- **Exact Fatal Error Message:**
  `Class "App\Support\CustomerPhone" not found` at `app/Http/Controllers/Api/V1/Auth/CustomerAuthController.php:129`.

---

## 3. Additional Latent Clean-Checkout Breakages Discovered on `b3557c2`

Had `backend-and-web` progressed past `phpstan analyse`, clean checkouts of `b3557c2` also had two hidden dependency gaps that were resolved by this reconciliation:

1. **Missing `ReservationTestHelpers::createCapturedPayment()`:**
   - `tests/Feature/Notifications/CompleteNotificationAuditAndIntegrationTest.php` (`L719`) was committed in `b3557c2` and calls `$this->createCapturedPayment($reservation)`.
   - That protected helper method resided only in modified uncommitted `tests/Support/ReservationTestHelpers.php` (`+16` lines). Resolved in commit `ccaac6c`.
2. **Dangling Route Action References in `routes/api.php`:**
   - `routes/api.php` (`L45`, `L46`, `L143`) declared `OwnerCaseController::downloadAttachment`, `CustomerProtectionController::downloadAttachment`, and `CustomerProtectionController::decideRelocation`, while those 3 controller methods resided only in the uncommitted working tree. Resolved in commit `ccaac6c`.

---

## 4. Resolution Confirmation

After committing `dab6112` (`CustomerPhone` + migration + auth closure), `ccaac6c` (security/operations/route closure + `ReservationTestHelpers`), and `341b4f4` (`94` permanent regression suites), a full isolated clean checkout (`D:\tijum-ci-verify` at `341b4f4`) passed:
- `composer run lint:check`: **PASSED**
- `composer run types:check`: **PASSED (`0` errors)**
- `php vendor/bin/phpunit`: **`983` tests (`951` passed, `32` intentional MySQL-only skipped, `11,040` assertions, `0` failures)**
- `php vendor/bin/phpunit -c phpunit.mysql.xml.dist --fail-on-skipped`: **`32/32` PASSED (`185` assertions, `0` skipped, `0` failures)**
