# 05 — Database Migration Safety Report

**Target Migration:** [`database/migrations/2026_12_03_175128_normalize_and_enforce_unique_customer_phone.php`](../../database/migrations/2026_12_03_175128_normalize_and_enforce_unique_customer_phone.php)  
**Target Table & Column:** `users.phone` (`VARCHAR(32) NULL`) & `users.phone_verified_at`

---

## 1. Execution Logic & Edge-Case Behavior Audit

1. **Streaming Scan (`lazyById()`):** Reads non-null `users.phone` rows in ascending ID chunks inside `DB::transaction(...)` without loading all customer records simultaneously.
2. **Canonicalization:** Computes `$canonical = CustomerPhone::loginNumber($user->phone) ?: null;`:
   - Accepts strings matching `/^[+0-9\s()\-]+$/D`, strips formatting punctuation, and strips leading `91` when the digit string is `12` digits long (e.g., `+91 (987) 654-3210` -> `9876543210`).
   - Returns `null` for non-phone strings (e.g., emails/letters) AND punctuation/whitespace-only values (`'---'`, `'   '`, `'+() '` — hardened in `dab6112`).
3. **Fail-Closed Duplicate Collision Guard:**
   - Before executing any `UPDATE`, tracks canonical phone ownership in `$ownersByPhone`.
   - If two distinct rows normalize to the same canonical non-null phone, throws `RuntimeException("Resolve the duplicate customer phone for user IDs {$ownersByPhone[$canonical]} and {$user->id} before migrating.")`.
   - The surrounding `DB::transaction(...)` rolls back completely — **no user rows are merged, overwritten, or deleted automatically**.
4. **Invalid Phone Nullification:**
   - When `$canonical === null` and `$user->phone !== null`, updates both `phone => null` and `phone_verified_at => null` so stale verification timestamps cannot persist on cleared invalid values.
5. **Unique Constraint & Rollback:**
   - After normalization succeeds, `Schema::table('users', fn (Blueprint $table) => $table->unique('phone'))` adds `users_phone_unique`. Both MySQL 8 and SQLite permit multiple `NULL` rows under a `UNIQUE` index.
   - `down()` drops `users_phone_unique` cleanly. Formatted historical strings (such as `+91 ` prefixes) are intentionally normalized in-place and are not re-expanded on `down()`.

---

## 2. Local Database & Isolated Migration Verification

### A. Read-Only Audit on Local `tijum` Database
- Inspected `users.phone` across `tijum` (`mysql:127.0.0.1:3306`):
  - **Row count:** `4` users (IDs `6`, `7`, `8`, `9`)
  - **Non-null phones:** `4` (`len=13`, `+91...` format needing normalization -> canonical 10 digits)
  - **Null / invalid phones:** `0`
  - **Duplicate canonical phones:** `0` collisions (`safe to migrate`)

### B. Automated Verification Coverage
- **Unit/Migration Regression Suite (`tests/Feature/Auth/CustomerPhoneNormalizationAndMigrationTest.php`):**
  1. `test_customer_phone_normalizes_indian_and_formatted_numbers_and_rejects_non_phone_inputs`
  2. `test_migration_normalizes_valid_phones_clears_invalid_phones_and_enforces_uniqueness`
  3. `test_migration_aborts_and_rolls_back_without_data_loss_when_canonical_phones_collide`
- **Clean-Checkout Fresh Migrations (`341b4f4`):**
  - Isolated SQLite `migrate:fresh --force --no-interaction`: `2026_12_03_175128_normalize_and_enforce_unique_customer_phone` **DONE (`12.17ms`)**.
  - Isolated MySQL 8.0.46 `tijum_test` `migrate:fresh --force --no-interaction`: **DONE (all migrations clean, `0` errors)**.

---

## 3. MySQL Transaction & DDL Behavior Analysis

- **Duplicate Detection Ordering:** All canonical collisions are detected inside `DB::transaction()` via `lazyById()` **before any `UPDATE` runs** — throwing `RuntimeException` immediately aborts with `0` modified rows.
- **MySQL Implicit DDL Commit Isolation:** In MySQL 8, `ALTER TABLE ... ADD UNIQUE INDEX` triggers an implicit commit. Because `Schema::table('users', fn (Blueprint $table) => $table->unique('phone'))` executes **strictly after** `DB::transaction()` closes, MySQL never splits an active DML transaction mid-normalization. In the unlikely event a concurrent live write inserts a duplicate phone between transaction commit and `ALTER TABLE`, MySQL rejects `ADD UNIQUE INDEX` cleanly without corrupting data, and re-running the idempotent migration after deduplicating completes cleanly. Executing during a brief write-quiet window plus running the SQL pre-flight query prevents that race.

## 4. Customer Authentication Impact of Clearing Invalid Historical Phones

- Rows whose `users.phone` contains non-phone text or empty punctuation are set to `phone = NULL` and `phone_verified_at = NULL`.
- Because `CustomerPhone::loginNumber()` already returned `null` for such inputs across `FortifyServiceProvider`, `CustomerAuthController`, and password-reset endpoints, those accounts **could not log in or reset passwords via that invalid phone string previously**.
- All affected accounts retain intact **`email` + `password` authentication** and can register a valid canonical phone number at any time via profile settings.

## 5. Production Pre-Flight Duplicate Check (Mandatory Operator SQL)

Before running `php artisan migrate` in staging or production, run this read-only duplicate detection query against production MySQL 8+:

```sql
SELECT
    CASE
        WHEN LENGTH(REGEXP_REPLACE(phone, '[^0-9]', '')) = 12
             AND LEFT(REGEXP_REPLACE(phone, '[^0-9]', ''), 2) = '91'
            THEN SUBSTRING(REGEXP_REPLACE(phone, '[^0-9]', ''), 3)
        ELSE REGEXP_REPLACE(phone, '[^0-9]', '')
    END AS canonical_phone,
    COUNT(*) AS row_count,
    GROUP_CONCAT(id ORDER BY id SEPARATOR ',') AS user_ids
FROM users
WHERE phone IS NOT NULL
  AND phone REGEXP '^[+0-9 ()-]+$'
  AND REGEXP_REPLACE(phone, '[^0-9]', '') <> ''
GROUP BY canonical_phone
HAVING COUNT(*) > 1;
```

If any rows are returned, resolve duplicate ownership operationally **before** running migrations.
