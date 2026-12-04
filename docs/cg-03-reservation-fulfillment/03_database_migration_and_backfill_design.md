# CG-03 — Database Migration & Non-Fabricating Backfill Design

## 1. Migration Artifact

`database/migrations/2026_12_04_120000_add_fulfillment_lifecycle_to_reservations_table.php`

### 1.1 `reservations` Additive Schema Changes
Added nullable / low-friction operational fulfillment columns:
- `fulfillment_status` (`string(32)->nullable()`, indexed with `(status, fulfillment_status, check_in_date, checkout_date)`)
- `early_check_in_approved_at` (`timestamp->nullable()`)
- `early_check_in_approved_by_type` / `early_check_in_approved_by_id`
- `early_departure` (`boolean->default(false)`)
- `departure_classification` (`string(32)->nullable()`)
- `departure_reason` (`string(500)->nullable()`)
- `no_show_reported_at`, `no_show_reported_by_type`, `no_show_reported_by_id`, `no_show_reason`
- `no_show_confirmed_at`, `no_show_confirmed_by_admin_id`
- `fulfillment_review_reason`, `fulfillment_corrected_at`, `fulfillment_corrected_by_admin_id`

### 1.2 Immutable Audit Table (`reservation_fulfillment_events`)
Tracks every state transition and admin intervention:
- Columns: `id`, `reservation_id` (FK cascadeOnDelete), `event_type`, `previous_status`, `new_status`, `actor_type`, `actor_id`, `reason`, `notes`, `metadata` (JSON), `idempotency_key` (`string(120)->nullable()`), `occurred_at` (`timestamp`), `created_at` (`timestamp->nullable()`).
- Indexes:
  - `(reservation_id, occurred_at)` (`res_fulfillment_events_res_time_idx`)
  - `(reservation_id, event_type)`
  - Unique `(reservation_id, idempotency_key)` (`res_fulfillment_events_idemp_unique`)
- Model Integrity (`App\Models\ReservationFulfillmentEvent`):
  - `const UPDATED_AT = null;`
  - Eloquent `updating` and `deleting` hooks throw `LogicException` so historical audit rows cannot be edited or erased via ORM operations.

## 2. Trustworthy Non-Fabricating Backfill Strategy

To avoid inventing unverified attendance for historical stays whose check-in/out occurred prior to CG-03 UI adoption:
- Rows with `checked_out_at IS NOT NULL` backfill to `fulfillment_status = 'checked_out'`.
- Rows with `checked_in_at IS NOT NULL AND checked_out_at IS NULL` backfill to `fulfillment_status = 'checked_in'`.
- Historical rows where `checked_in_at IS NULL AND checked_out_at IS NULL` intentionally **retain `fulfillment_status = NULL`** rather than fabricating `checked_in` or `no_show` timestamps.
- Both `Reservation::effectiveFulfillmentStatus()` and `SettlementCalculationService` recognize `fulfillment_status === NULL` as `is_legacy_unrecorded` so historical bookings past `checkout_date + 24h` remain eligible for partner payout settlement.

## 3. Verification Results

Executed cleanly in `migrate:fresh --force --no-interaction` on both SQLite in-memory tests and isolated MySQL 8 (`tijum_test`, execution time ~7s including index creation and foreign-key constraints).
