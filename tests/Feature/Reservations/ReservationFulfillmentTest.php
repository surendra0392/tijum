<?php

declare(strict_types=1);

namespace Tests\Feature\Reservations;

use App\Actions\Financial\CreatePartnerSettlement;
use App\Enums\AdminRole;
use App\Enums\CaseCategory;
use App\Enums\FinancialOnboardingStatus;
use App\Enums\LinkedAccountStatus;
use App\Enums\ReservationFulfillmentStatus;
use App\Enums\ReservationStatus;
use App\Models\Admin;
use App\Models\CustomerProtectionCase;
use App\Models\NotificationDelivery;
use App\Models\Owner;
use App\Models\OwnerFinancialProfile;
use App\Models\Property;
use App\Models\PropertyRoom;
use App\Models\PropertyRoomType;
use App\Models\Reservation;
use App\Models\ReservationFulfillmentEvent;
use App\Models\ReservationRoomAllocation;
use App\Models\User;
use App\Services\Financial\SettlementCalculationService;
use App\Services\ReservationData;
use App\Services\Reservations\ReservationFulfillmentService;
use App\Services\Reviews\ReviewEligibilityService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Support\ReservationTestHelpers;
use Tests\TestCase;

class ReservationFulfillmentTest extends TestCase
{
    use RefreshDatabase;
    use ReservationTestHelpers;

    private function createEligibleFinancialProfile(Owner $owner): void
    {
        OwnerFinancialProfile::query()->create([
            'owner_id' => $owner->id,
            'legal_business_name' => 'CG03 Stays Pvt Ltd',
            'business_constitution' => 'private_limited',
            'pan_number' => 'CGTST1234F',
            'pan_verified_at' => now(),
            'gst_registered' => false,
            'supplier_legal_classification' => 'unregistered',
            'razorpay_account_id' => 'acc_cg03_'.Str::random(8),
            'linked_account_status' => LinkedAccountStatus::Active,
            'bank_beneficiary_name' => 'CG03 Stays',
            'bank_account_number_masked' => '•••• •••• 4321',
            'bank_ifsc' => 'HDFC0001234',
            'bank_name' => 'HDFC Bank',
            'onboarding_status' => FinancialOnboardingStatus::Active,
            'verified_at' => now(),
        ]);
    }

    /**
     * @return array{owner: Owner, property: Property, roomType: PropertyRoomType, room: PropertyRoom, customer: User, reservation: Reservation}
     */
    private function createAllocatedPaidStay(
        string $checkInDate,
        string $checkoutDate,
        bool $earlyRequested = false,
        ?string $requestedArrival = null,
        bool $earlyEnabled = false,
    ): array {
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property, earlyCheckIn: $earlyEnabled);
        $room = $this->createActiveRoom($property, $roomType, 'F-101');
        $customer = $this->createCustomerUser();

        $reservation = Reservation::factory()->confirmed()->create([
            'property_id' => $property->id,
            'property_room_type_id' => $roomType->id,
            'user_id' => $customer->id,
            'status' => ReservationStatus::Confirmed,
            'check_in_date' => $checkInDate,
            'checkout_date' => $checkoutDate,
            'total_amount_minor' => 200000,
            'original_amount_minor' => 200000,
            'net_partner_payable_minor' => 170000,
            'early_check_in_requested' => $earlyRequested,
            'requested_arrival_time' => $requestedArrival,
            'quantity' => 1,
        ]);

        $this->createCapturedPayment($reservation);
        ReservationRoomAllocation::query()->create([
            'reservation_id' => $reservation->id,
            'property_room_id' => $room->id,
            'allocated_quantity' => 1,
        ]);

        return [
            'owner' => $owner,
            'property' => $property,
            'roomType' => $roomType,
            'room' => $room,
            'customer' => $customer,
            'reservation' => $reservation->fresh(),
        ];
    }

    public function test_check_in_enforces_payment_room_allocation_timing_early_approval_and_idempotency(): void
    {
        $tz = 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->toDateString();
        $checkout = CarbonImmutable::now($tz)->addDays(3)->toDateString();

        $service = app(ReservationFulfillmentService::class);
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property, earlyCheckIn: true);
        $room = $this->createActiveRoom($property, $roomType, 'C-101');
        $customer = $this->createCustomerUser();

        // 1. Rejects un-paid reservation
        $unpaid = Reservation::factory()->confirmed()->create([
            'property_id' => $property->id,
            'property_room_type_id' => $roomType->id,
            'user_id' => $customer->id,
            'check_in_date' => $today,
            'checkout_date' => $checkout,
            'early_check_in_requested' => true,
            'requested_arrival_time' => '07:30:00',
            'quantity' => 1,
        ]);

        $this->travelTo(CarbonImmutable::parse($today.' 10:00:00', $tz));

        try {
            $service->confirmCheckIn($unpaid, 'owner', $owner->id);
            $this->fail('Unpaid reservation must not be checked in.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reservation', $e->errors());
        }

        // 2. Rejects paid but unallocated reservation
        $this->createCapturedPayment($unpaid);
        try {
            $service->confirmCheckIn($unpaid->fresh(), 'owner', $owner->id);
            $this->fail('Unallocated reservation must not be checked in.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reservation', $e->errors());
        }

        // Allocate room
        ReservationRoomAllocation::query()->create([
            'reservation_id' => $unpaid->id,
            'property_room_id' => $room->id,
            'allocated_quantity' => 1,
        ]);

        // 3. Rejects check-in before 07:00 IST even if early arrival requested/approved
        $this->travelTo(CarbonImmutable::parse($today.' 06:30:00', $tz));
        $approved = $service->approveEarlyCheckIn($unpaid->fresh(), 'owner', $owner->id, 'Room ready from 07:30 IST.');
        $this->assertNotNull($approved->early_check_in_approved_at);
        $this->assertNull($approved->checked_in_at, 'Approving early check-in must NOT auto-check-in the guest.');

        try {
            $service->confirmCheckIn($approved, 'owner', $owner->id);
            $this->fail('Check-in before 07:00 IST must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reservation', $e->errors());
        }

        // 4. Rejects unapproved early check-in at 07:45 IST
        $unapprovedEarly = $this->createAllocatedPaidStay($today, $checkout, true, '07:30:00', true)['reservation'];
        $this->travelTo(CarbonImmutable::parse($today.' 07:45:00', $tz));
        try {
            $service->confirmCheckIn($unapprovedEarly, 'owner', $owner->id);
            $this->fail('Unapproved check-in before 09:00 IST must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reservation', $e->errors());
        }

        // 5. Permits approved early check-in at 07:45 IST with idempotency deduplication
        $result1 = $service->confirmCheckIn($approved->fresh(), 'owner', $owner->id, 'ID verified at 07:45.', 'checkin-key-1');
        $result2 = $service->confirmCheckIn($approved->fresh(), 'owner', $owner->id, 'Duplicate click', 'checkin-key-1');

        $this->assertFalse($result1['replayed']);
        $this->assertTrue($result2['replayed']);
        $this->assertSame(ReservationFulfillmentStatus::CheckedIn, $result2['reservation']->fulfillment_status);
        $this->assertSame('ID verified at 07:45.', $result2['reservation']->check_in_notes);
        $this->assertSame(
            1,
            ReservationFulfillmentEvent::query()
                ->where('reservation_id', $approved->id)
                ->where('event_type', 'check_in_confirmed')
                ->count(),
        );
    }

    public function test_early_checkout_preserves_booking_dates_pricing_and_capacity(): void
    {
        $tz = 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->toDateString();
        $checkout = CarbonImmutable::now($tz)->addDays(5)->toDateString();
        $setup = $this->createAllocatedPaidStay($today, $checkout);
        $reservation = $setup['reservation'];
        $owner = $setup['owner'];

        $this->travelTo(CarbonImmutable::parse($today.' 10:00:00', $tz));
        $service = app(ReservationFulfillmentService::class);
        $reservation = $service->confirmCheckIn($reservation, 'owner', $owner->id, 'Checked in')['reservation'];

        // Customer departs 3 days early
        $this->travelTo(CarbonImmutable::parse($today, $tz)->addDays(2)->setTime(11, 0));
        $checkedOut = $service->confirmCheckOut(
            $reservation,
            'owner',
            $owner->id,
            'Keycard returned at desk.',
            'Customer concluded project work early.',
            idempotencyKey: 'checkout-key-1',
        )['reservation'];

        $this->assertSame(ReservationFulfillmentStatus::CheckedOut, $checkedOut->fulfillment_status);
        $this->assertTrue((bool) $checkedOut->early_departure);
        $this->assertSame('early_departure', $checkedOut->departure_classification);
        $this->assertSame('Customer concluded project work early.', $checkedOut->departure_reason);
        $this->assertSame($today, $checkedOut->check_in_date->toDateString());
        $this->assertSame($checkout, $checkedOut->checkout_date->toDateString());
        $this->assertSame(200000, $checkedOut->total_amount_minor);
        $this->assertSame(1, $checkedOut->quantity);

        // Idempotency replay does not overwrite reason/timestamp
        $replayed = $service->confirmCheckOut(
            $checkedOut,
            'owner',
            $owner->id,
            'Second attempt',
            'Another reason',
            idempotencyKey: 'checkout-key-1',
        );
        $this->assertTrue($replayed['replayed']);
        $this->assertSame('Customer concluded project work early.', $replayed['reservation']->departure_reason);
    }

    public function test_cancellation_is_mutually_excluded_after_check_in_check_out_and_no_show(): void
    {
        $tz = 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->toDateString();
        $checkout = CarbonImmutable::now($tz)->addDays(3)->toDateString();

        $setup = $this->createAllocatedPaidStay($today, $checkout);
        $reservation = $setup['reservation'];
        $customer = $setup['customer'];
        $owner = $setup['owner'];

        $this->travelTo(CarbonImmutable::parse($today.' 10:00:00', $tz));
        $service = app(ReservationFulfillmentService::class);
        $reservation = $service->confirmCheckIn($reservation, 'owner', $owner->id)['reservation'];

        // ReservationData and Resource report can_cancel = false
        $detail = app(ReservationData::class)->detail($reservation, 'customer');
        $this->assertFalse($detail['can_cancel']);

        $this->actingAs($customer)
            ->post(route('reservations.cancel', $reservation->booking_reference), ['reason' => 'Change of mind'])
            ->assertRedirect();
        $this->assertSame(ReservationStatus::Confirmed, $reservation->fresh()->status);

        // Owner cancellation also blocked
        $this->app['auth']->forgetGuards();
        $this->actingAs($owner, 'owner')
            ->post(route('owner.reservations.cancel', $reservation->booking_reference), ['reason' => 'Host request'])
            ->assertRedirect();
        $this->assertSame(ReservationStatus::Confirmed, $reservation->fresh()->status);

        // No-show booking cannot be cancelled either
        $noShowSetup = $this->createAllocatedPaidStay($today, $checkout);
        $service->reportNoShow($noShowSetup['reservation'], 'owner', $noShowSetup['owner']->id, 'Guest never showed up by noon.');
        $this->app['auth']->forgetGuards();
        $this->actingAs($noShowSetup['customer'])
            ->post(route('reservations.cancel', $noShowSetup['reservation']->booking_reference), ['reason' => 'Want refund'])
            ->assertRedirect();
        $this->assertSame(ReservationStatus::Confirmed, $noShowSetup['reservation']->fresh()->status);
    }

    public function test_no_show_releases_rooms_excludes_settlement_allows_dispute_and_gates_reviews_only_when_admin_confirmed(): void
    {
        $tz = 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->subDays(3)->toDateString();
        $checkout = CarbonImmutable::now($tz)->subDay()->toDateString();

        $setup = $this->createAllocatedPaidStay($today, $checkout);
        $reservation = $setup['reservation'];
        $owner = $setup['owner'];
        $customer = $setup['customer'];
        $this->createEligibleFinancialProfile($owner);

        // Rejects reporting no-show BEFORE scheduled check-in time (when date is future/today morning)
        $futureSetup = $this->createAllocatedPaidStay(
            CarbonImmutable::now($tz)->addDay()->toDateString(),
            CarbonImmutable::now($tz)->addDays(3)->toDateString(),
        );
        try {
            app(ReservationFulfillmentService::class)->reportNoShow(
                $futureSetup['reservation'],
                'owner',
                $futureSetup['owner']->id,
                'Too early to declare no-show.',
            );
            $this->fail('No-show before scheduled check-in must fail.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('reservation', $e->errors());
        }

        // Report no-show on past-due stay
        $service = app(ReservationFulfillmentService::class);
        $noShowRes = $service->reportNoShow(
            $reservation,
            'owner',
            $owner->id,
            'Guest did not arrive and phone was unreachable.',
            'noshow-1',
        )['reservation'];

        $this->assertSame(ReservationFulfillmentStatus::NoShow, $noShowRes->fulfillment_status);
        $this->assertNull($noShowRes->no_show_confirmed_at);
        $this->assertSame(0, ReservationRoomAllocation::query()->where('reservation_id', $noShowRes->id)->count());

        // Excluded from settlement calculation
        $eligible = app(SettlementCalculationService::class)->getEligibleReservations($owner);
        $this->assertFalse($eligible->contains('id', $noShowRes->id));

        // Customer can file FulfillmentDispute case via web endpoint
        $this->actingAs($customer)
            ->post(route('reservations.report-problem', $noShowRes->booking_reference), [
                'category' => CaseCategory::FulfillmentDispute->value,
                'description' => 'I arrived at 11 AM and reception turned me away.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('customer_protection_cases', [
            'reservation_id' => $noShowRes->id,
            'category' => CaseCategory::FulfillmentDispute->value,
        ]);

        // Close the open complaint temporarily to isolate review gate check
        CustomerProtectionCase::query()->where('reservation_id', $noShowRes->id)->delete();

        // While no_show_confirmed_at is null (partner-reported dispute open/unconfirmed), customer can STILL review past checkout
        $reviewService = app(ReviewEligibilityService::class);
        $beforeConfirm = $reviewService->checkEligibility($noShowRes->fresh(), $customer);
        $this->assertTrue($beforeConfirm->isEligible);

        // Once Admin confirms no-show, review eligibility is blocked
        $admin = Admin::factory()->role(AdminRole::Operations)->withTwoFactor()->create();
        $confirmedNoShow = $service->adminCorrectFulfillment(
            $noShowRes->fresh(),
            $admin,
            'confirm_no_show',
            'Call logs and CCTV confirmed guest never arrived.',
        );
        $this->assertNotNull($confirmedNoShow->no_show_confirmed_at);

        $afterConfirm = $reviewService->checkEligibility($confirmedNoShow, $customer);
        $this->assertFalse($afterConfirm->isEligible);
        $this->assertStringContainsString('no-show', strtolower($afterConfirm->reason));
    }

    public function test_admin_corrections_audit_immutability_and_settlement_reversal_guard(): void
    {
        $tz = 'Asia/Kolkata';
        $today = CarbonImmutable::now($tz)->subDays(5)->toDateString();
        $checkout = CarbonImmutable::now($tz)->subDays(3)->toDateString();

        $setup = $this->createAllocatedPaidStay($today, $checkout);
        $reservation = $setup['reservation'];
        $owner = $setup['owner'];
        $this->createEligibleFinancialProfile($owner);

        $financeAdmin = Admin::factory()->role(AdminRole::Finance)->withTwoFactor()->create();
        $opsAdmin = Admin::factory()->role(AdminRole::Operations)->withTwoFactor()->create();
        $service = app(ReservationFulfillmentService::class);

        $this->travelTo(CarbonImmutable::parse($checkout.' 07:30:00', $tz));
        $reservation = $service->confirmCheckIn($reservation, 'admin', $opsAdmin->id, 'Verified arrival log', adminOverride: true, overrideReason: 'Backdated arrival entry')['reservation'];
        $reservation = $service->confirmCheckOut($reservation, 'owner', $owner->id)['reservation'];

        // Audit event model enforces append-only immutability
        $event = ReservationFulfillmentEvent::query()->where('reservation_id', $reservation->id)->firstOrFail();
        try {
            $event->forceFill(['notes' => 'Tampered'])->save();
            $this->fail('ReservationFulfillmentEvent update must throw LogicException.');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        // Advance past settlement hold window and create an active settlement
        $this->travelTo(CarbonImmutable::now($tz)->addDays(2));
        $settlement = app(CreatePartnerSettlement::class)->execute($owner, $financeAdmin, [$reservation->id]);
        $this->assertNotNull($settlement);

        // Reversing check-out must be BLOCKED once settlement exists
        try {
            $service->adminCorrectFulfillment(
                $reservation->fresh(),
                $opsAdmin,
                'reverse_check_out',
                'Attempting illegal reversal after settlement created.',
            );
            $this->fail('Checkout reversal must be blocked when settlement exists.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('settlement', $e->errors());
        }

        // Flag review required and ensure status is updated cleanly
        $flagged = $service->adminCorrectFulfillment(
            $reservation->fresh(),
            $opsAdmin,
            'flag_review_required',
            'Flagged for operational audit verification.',
        );
        $this->assertSame(ReservationFulfillmentStatus::ReviewRequired, $flagged->fulfillment_status);
        $this->assertSame(
            'Flagged for operational audit verification.',
            $flagged->fulfillment_review_reason,
        );
    }

    public function test_legacy_unrecorded_stays_remain_settleable_and_customer_never_sees_room_numbers(): void
    {
        $tz = 'Asia/Kolkata';
        $setup = $this->createAllocatedPaidStay(
            CarbonImmutable::now($tz)->subDays(6)->toDateString(),
            CarbonImmutable::now($tz)->subDays(3)->toDateString(),
        );
        $reservation = $setup['reservation'];
        $owner = $setup['owner'];
        $customer = $setup['customer'];
        $this->createEligibleFinancialProfile($owner);

        // Simulate historical reservation prior to CG-03: fulfillment_status = null, checked_in_at = null, checked_out_at = null
        $reservation->forceFill([
            'fulfillment_status' => null,
            'checked_in_at' => null,
            'checked_out_at' => null,
            'check_in_notes' => 'Internal desk note: VIP guest',
            'checkout_notes' => 'Internal checkout inspection note',
        ])->save();

        // Settlement eligibility preserves legacy null stays after hold period
        $eligible = app(SettlementCalculationService::class)->getEligibleReservations($owner);
        $this->assertTrue($eligible->contains('id', $reservation->id));

        // Customer web payload hides allocated physical rooms and internal desk notes
        $customerDetail = app(ReservationData::class)->detail($reservation->fresh(['allocations.room', 'property', 'roomType']), 'customer');
        $this->assertArrayNotHasKey('allocated_rooms', $customerDetail);
        $this->assertArrayNotHasKey('room_history', $customerDetail);
        $this->assertNull($customerDetail['check_in_notes']);
        $this->assertNull($customerDetail['checkout_notes']);
    }

    public function test_overdue_scheduled_command_alerts_partners_without_mutating_fulfillment_state(): void
    {
        $tz = 'Asia/Kolkata';
        $yesterday = CarbonImmutable::now($tz)->subDay()->toDateString();
        $tomorrow = CarbonImmutable::now($tz)->addDay()->toDateString();

        $overdueArrival = $this->createAllocatedPaidStay($yesterday, $tomorrow)['reservation'];

        $this->travelTo(CarbonImmutable::now($tz)->setTime(11, 0));
        $this->artisan('tijum:send-notification-reminders')->assertSuccessful();

        $overdueArrival->refresh();
        $this->assertNull($overdueArrival->checked_in_at);
        $this->assertNull($overdueArrival->checked_out_at);
        $this->assertNull($overdueArrival->no_show_reported_at);
        $this->assertNotSame(ReservationFulfillmentStatus::NoShow, $overdueArrival->fulfillment_status);

        $this->assertTrue(
            NotificationDelivery::query()
                ->where('template_code', 'like', 'partner.fulfillment_overdue_alert.%')
                ->where('related_reference', $overdueArrival->booking_reference)
                ->exists(),
        );
    }
}
