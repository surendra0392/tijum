# CG-03 — Backend Architecture & Service Contracts

## 1. Core Service (`App\Services\Reservations\ReservationFulfillmentService`)

All fulfillment state transitions flow through `ReservationFulfillmentService` inside `DB::transaction(..., 3)` under pessimistic lock order `Property -> Reservation`:

1. **`evaluateSnapshot(Reservation $reservation, ?CarbonImmutable $now = null): array<string, mixed>`**
   - Pure read-only evaluator returning normalized `fulfillment_status`, labels, timing bounds (`scheduled_check_in_at`, `scheduled_checkout_at`, `earliest_permitted_check_in_at`), overdue hours, `is_legacy_unrecorded`, action capability flags (`can_approve_early_check_in`, `can_check_in`, `can_check_out`, `can_report_no_show`), human-readable block reasons, and early departure / no-show metadata.
2. **`approveEarlyCheckIn(Reservation $reservation, string $actorType, int $actorId, ?string $notes = null): Reservation`**
   - Validates confirmed state, no existing check-in/out/no-show, `early_check_in_requested === true`, and `StayTimingPolicy::isRoomTypeEarlyCheckInEnabled()`.
   - Grants early check-in permission (`early_check_in_approved_at`) while strictly keeping `checked_in_at === null`.
3. **`confirmCheckIn(..., bool $adminOverride = false, ?string $overrideReason = null): array{reservation: Reservation, replayed: bool}`**
   - Checks idempotency against `reservation_fulfillment_events` before mutating state.
   - Enforces captured payment (`PaymentStatus::Captured`), full physical room allocation (`allocatedQuantity >= quantity`), `status === Confirmed`, non-no-show, and `now >= earliestPermittedCheckInAt` unless valid admin override with >=10 char reason is supplied.
4. **`confirmCheckOut(..., ?string $departureReason = null, bool $isEarlyDepartureFlag = false, ?string $idempotencyKey = null)`**
   - Requires `status === Confirmed` and `checked_in_at !== null`.
   - Classifies departure as `early_departure` (before scheduled checkout day in IST or explicit early flag), `delayed_departure` (past scheduled checkout + grace), or `scheduled_departure`.
   - Preserves original dates, pricing, and room capacity.
5. **`reportNoShow(..., string $reason, ?string $idempotencyKey = null)`**
   - Requires reason >= 10 chars, `checked_in_at === null && checked_out_at === null`, `now >= scheduledCheckIn + graceHours`.
   - Sets `fulfillment_status = 'no_show'`, snapshots released room history (`status = 'released'`, `released_at = $now`), deletes active `ReservationRoomAllocation` records to release room assignment capacity, logs `no_show_reported`, and dispatches notifications post-commit.
6. **`adminCorrectFulfillment(Reservation $reservation, Admin $admin, string $action, string $reason, ?string $notes = null): Reservation`**
   - Verifies admin role/permission (`reservations.manage` or `operations.manage`) and reason >= 10 chars.
   - Blocks `reverse_check_out` (and settlement-impacting reversals) if `PartnerSettlementItem` links the reservation to a non-cancelled settlement batch.

## 2. Backward-Compatible Model Sync & Allocation Locks

- `App\Models\Reservation` (`markCheckedIn`, `markCheckedOut`, `undoCheckIn`, `undoCheckOut`) sync `fulfillment_status` consistently when legacy callers interact with attendance timestamps.
- `App\Actions\Reservations\SaveReservationAllocations` locks & blocks room allocation edits while `$locked->isNoShow()`.
- All Web (`OwnerFrontDeskController`, `Owner\Reservations\ReservationCheckInOutController`, `AdminCheckInController`, `AdminCheckOutController`, `Admin\Reservations\ReservationController`) and REST API v1 (`Api\V1\Owner\OwnerReservationController`) controllers delegate directly to `ReservationFulfillmentService`.
