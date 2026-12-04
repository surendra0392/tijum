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
   - Requires reason >= 10 chars, `checked_in_at === null && checked_out_at === null`, `now >= scheduledCheckIn + graceHours` (`TIJUM_NO_SHOW_GRACE_HOURS=0` acts solely as an anti-premature-reporting floor).
   - Sets `fulfillment_status = 'no_show'` (`no_show_reported_at = $now`, `no_show_confirmed_at = null`) and `fulfillment_review_reason`, **keeps active `ReservationRoomAllocation` rows and `room_allocation_history` protected**, logs `no_show_reported`, and dispatches customer dispute + admin review notifications post-commit.
6. **`adminCorrectFulfillment(Reservation $reservation, Admin $admin, string $action, string $reason, ?string $notes = null): Reservation`**
   - Verifies active admin role/permission (`operations.manage` or `bookings.manage`) and reason >= 10 chars.
   - Blocks `reverse_check_in`, `reverse_check_out`, `confirm_no_show`, and `overturn_no_show` if `PartnerSettlementItem` links the reservation to a non-cancelled/non-failed settlement batch.
   - `confirm_no_show` (and ONLY admin confirmation) sets `no_show_confirmed_at`, snapshots active room history as `status = 'released'` (`released_at = $now`), and deletes active `ReservationRoomAllocation` records.
   - `overturn_no_show` restores `awaiting_arrival` with original physical room allocations untouched.

## 2. Backward-Compatible Model Sync & Allocation Locks

- `App\Models\Reservation` (`markCheckedIn`, `markCheckedOut`, `undoCheckIn`, `undoCheckOut`) sync `fulfillment_status` consistently when legacy callers interact with attendance timestamps.
- `App\Actions\Reservations\SaveReservationAllocations` locks & blocks room allocation edits while `$locked->isNoShow()`.
- All Web (`OwnerFrontDeskController`, `Owner\Reservations\ReservationCheckInOutController`, `AdminCheckInController`, `AdminCheckOutController`, `Admin\Reservations\ReservationController`) and REST API v1 (`Api\V1\Owner\OwnerReservationController`) controllers delegate directly to `ReservationFulfillmentService`.
