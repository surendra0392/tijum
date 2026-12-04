# CG-08: Availability and Same-Room Continuity

**Document:** `docs/cg-08-stay-extension-modification/03_AVAILABILITY_AND_SAME_ROOM_CONTINUITY.md`
**Primary Services:** `App\Services\ReservationAvailabilityService`, `App\Services\Reservations\StayExtensionQuoteService`, `App\Actions\Reservations\SaveReservationAllocations`, `App\Services\ReservationData`

---

## 1. Half-Open Night Interval Model

All occupancy calculations treat stay intervals as `[start_date, end_date)` in `Asia/Kolkata`:
- A reservation occupying `2026-12-06` to `2026-12-09` holds nights `Dec 6, 7, 8`.
- An incoming guest checking in on `2026-12-09` (standard `12:00 IST`) does **not** conflict with a stay checking out at `08:00 IST` on `2026-12-09`.
- For any confirmed reservation with extensions, `ReservationAvailabilityService` uses `COALESCE(effective_checkout_date, checkout_date)` as the authoritative end bound for confirmed stays, **plus** non-expired `ReservationExtensionStatus::AwaitingPayment` holds `[previous_checkout_date, new_checkout_date)`.

---

## 2. Same-Room / Shared-Bed Continuity Enforcement

Verified via `ReservationAvailabilityService::extensionSameRoomAvailability()`:

1. **Private Room Mode (`PropertyRoomTypeMode::Private`):**
   - For each allocated room (`$reservation->allocations`), checks the exact same `property_room_id` across the requested extension window `[previous_checkout_date, new_checkout_date)`.
   - Excludes the extending reservation's own base window while detecting conflicts from:
     - Any overlapping `Confirmed` or active `AwaitingPayment` initial booking allocated to that physical room.
     - Any competing non-expired `AwaitingPayment` or `Confirmed` extension holding that physical room (excluding `$excludingExtensionId` when re-quoting own hold).
     - Any property-wide, room-type-wide, or room-specific active `PropertyAvailabilityBlock` overlapping the extension dates.
     - Total continuous stay horizon limits (`check_in_date` -> `new_checkout_date`) enforced against room-type booking rules.
   - Even if *other* rooms of the same room type (e.g., Room `102`) are vacant, extension is **blocked** if the guest's current allocated room (Room `101`) is unavailable — preserving TIJUM's continuous same-room guarantee without involuntary mid-stay moves.

2. **Shared Room / Bed Mode (`PropertyRoomTypeMode::Shared`):**
   - Computes occupied beds on the exact allocated `property_room_id` across the extension window `[previous_checkout_date, new_checkout_date)` (summing `allocated_quantity` from other reservations, other active extension holds, and `PropertyAvailabilityBlock` bed-level blocks).
   - Permits extension **only** if `$otherOccupiedBeds + $reservation->quantity <= $roomType->sharing_capacity`.
   - Partial occupancy on a 4-bed dorm remains extendable until adding `$reservation->quantity` would breach room capacity.

---

## 3. Protection Against Downstream Mutations

- **Competing New Bookings:** `ReservationAvailabilityService` factors both confirmed extended stays (`effective_checkout_date`) and un-expired `AwaitingPayment` extension holds into property/room-type capacity and `ReservationData::availableRooms()` assignment pools, preventing a new booking from colliding with an in-progress extension payment.
- **Physical Room Assignment Changes:** `SaveReservationAllocations` locks and validates active extension hold windows before allowing a partner to reassign a reservation's physical rooms.
- **Room Deactivation & Property Suspension:** `DeleteOrDeactivateRoomType` and `TogglePropertyOperationalStatus` factor active extended stays (`effective_checkout_date`) and active extension holds before deactivating rooms/types.

---

## 4. Non-Destructive Rejection Behavior

When Room `101` is blocked (tested both in `Cg08StayExtensionWorkflowTest::test_same_room_continuity_blocks_overlap_conflicts_and_preserves_original_stay()` and live Browser QA on `TIJ-QA-EXT01` where Monthly `+30d` overlapped `TIJ-QA-BLOCK`):
- `StayExtensionQuoteService::getOptions()` marks only the conflicting package(s) `available: false` with a clear customer-friendly message (zero room numbers disclosed!).
- Server-side `CreateStayExtension::execute()` rejects any forced submission for the blocked package.
- The original reservation remains completely unchanged (`status = Confirmed`, original `checkout_date` intact).
