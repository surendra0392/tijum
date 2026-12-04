# CG-08: Database Schema and Concurrency Design

**Document:** `docs/cg-08-stay-extension-modification/02_DATABASE_SCHEMA_AND_CONCURRENCY_DESIGN.md`
**Migration:** `database/migrations/2026_12_05_000100_create_stay_extensions_architecture.php`

---

## 1. Schema Changes

### 1.1 New Table: `reservation_extensions`
Stores authoritative package quotes, room allocation snapshots, commission snapshots, and payment lifecycle timestamps for every requested extension:

- **Identity & Keys:** `id`, `extension_reference` (`varchar(64)` unique, format `EXT-YYYYMMDD-XXXXXXXX`), `reservation_id` (`restrictOnDelete`), `user_id`, `property_id`, `property_room_type_id`, `sequence_number` (`unsignedSmallInteger`), `submission_token` (`uuid` unique).
- **Dates & Duration:** `previous_checkout_date`, `new_checkout_date`, `duration_type`, `duration_quantity`, `additional_days`, `quantity`, `guest_count`, `quantity_basis`, `rate_unit`.
- **Financial & Snapshots:** `currency_code`, `unit_rate_minor`, `total_amount_minor`, `snapshot_food_provided`, `snapshot_breakfast_included`, `snapshot_lunch_included`, `snapshot_dinner_included`, `food_differs_from_original`, `cancellation_policy_version`, `cancellation_policy_snapshot` (JSON), commission fields (`commission_agreement_id`, `commission_agreement_version`, `commission_rate_bps`, `commission_base_type`, `commissionable_base_minor`, `commission_amount_minor`, `commission_tax_amount_minor`, `net_partner_payable_minor`, `commission_currency`, `commission_status`).
- **Continuity & Review State:** `allocated_room_snapshot` (JSON array of `{property_room_id, room_number, allocated_quantity}`), `payment_deadline_at`, `confirmed_at`, `expired_at`, `cancelled_at`, `failed_at`, `failure_reason`, `requires_refund_review`, `metadata` (JSON).
- **Constraints & Indexes:**
  - `UNIQUE (reservation_id, sequence_number)` (`re_res_seq_unique`)
  - `UNIQUE (submission_token)`
  - `INDEX (reservation_id, status)` (`re_res_status_idx`)
  - `INDEX (property_room_type_id, status, previous_checkout_date, new_checkout_date)` (`re_roomtype_window_idx`)
  - `INDEX (property_id, status, confirmed_at)` (`re_prop_status_confirmed_idx`)
  - `INDEX (status, payment_deadline_at)` (`re_status_deadline_idx`)

### 1.2 Additive Columns on `reservations`
- `effective_checkout_date` (`date`, nullable, indexed alongside `status` as `res_status_eff_checkout_idx`)
- `confirmed_extension_days` (`unsignedSmallInteger`, default `0`)
- `confirmed_extensions_count` (`unsignedSmallInteger`, default `0`)
- `extended_total_amount_minor` (`unsignedBigInteger`, default `0`)

### 1.3 Additive Columns on `reservation_payments`
- `payment_purpose` (`varchar(32)`, default `'initial_booking'`)
- `reservation_extension_id` (`nullable`, FK -> `reservation_extensions.id` `restrictOnDelete`, indexed `[reservation_extension_id, status]`)

### 1.4 Additive Column on `partner_settlement_items` (verified via migration)
- Supports distinguishing `SettlementItemType::StayExtensionPayable` (`stay_extension_payable`) items scoped to `reservation_extension_id` so base stays and extensions settle 1:1 without double settlement.

---

## 2. Canonical Deadlock-Free Lock Hierarchy

Every mutating action across booking, extension creation, extension confirmation, room allocation updates, checkout, and settlement executes inside `DB::transaction(..., 3)` using **strictly ordered `lockForUpdate()` acquisitions** to prevent InnoDB deadlocks:

1. **Inventory & Hold Path (`CreateStayExtension`, `ConfirmStayExtension`, `ReserveRoomAvailability`, `SaveReservationAllocations`):**
   `Property` -> `PropertyRoomType` -> `Reservation` (ordered `id ASC`) -> `PropertyRoom` (`id ASC`) -> `ReservationExtension`.
2. **Checkout vs. Extension Confirmation Race (`ReservationFulfillmentService` & `ConfirmStayExtension`):**
   Both acquire `Property` / `Reservation` lock before evaluating `checked_out_at` vs. `payment_deadline_at`. If partner checks out first, `ConfirmStayExtension` detects checkout inside the locked transaction and routes captured funds to `RequiresReconciliation` (`requires_refund_review = true`).
3. **Payment Order Gateway Isolation (`InitiateExtensionPaymentOrder`):**
   Enforces `DB::transactionLevel() === 0` before network calls, commits a `temp_*` `ReservationPayment` claim under `lockForUpdate()`, calls Razorpay `/v1/orders`, and updates the row with the real `gateway_order_id`.

---

## 3. MySQL 8 Rollback & Fresh Migration Verification

Executed cleanly on local MySQL 8 (`tijum_ci_test`):
- `php artisan migrate:fresh --force --no-interaction` -> exit `0`
- `php artisan migrate:rollback --step=1 --force --no-interaction` -> cleanly dropped `2026_12_05_000100_create_stay_extensions_architecture`
- `php artisan migrate --force --no-interaction` -> re-applied cleanly with exit `0`
- Concurrency invariants proven by 6 dedicated InnoDB locking tests (`C1`–`C6`) in `tests/Feature/Reservations/MySqlStayExtensionConcurrencyTest.php` (`43/43` total MySQL tests passed, `0` skipped).
