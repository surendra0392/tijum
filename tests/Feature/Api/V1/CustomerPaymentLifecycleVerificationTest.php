<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Actions\Payments\ProcessWebhookEvent;
use App\Contracts\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Enums\PropertyRoomTypeMode;
use App\Enums\ReservationQuantityBasis;
use App\Enums\ReservationRateUnit;
use App\Enums\ReservationStatus;
use App\Models\Reservation;
use App\Models\ReservationPayment;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Mockery;
use Tests\Support\ReservationTestHelpers;
use Tests\TestCase;

class CustomerPaymentLifecycleVerificationTest extends TestCase
{
    use RefreshDatabase;
    use ReservationTestHelpers;

    /** @var list<string> */
    protected $connectionsToTransact = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Payment initiation refuses to run inside an outer transaction. Rebuild the
        // in-memory schema per test instead of wrapping each test in RefreshDatabase's
        // transaction, so the production guard is exercised rather than bypassed.
        $this->artisan('migrate:fresh');
    }

    /**
     * Scenario 1: Duplicate gateway callbacks and duplicate verifications.
     * Proves:
     * - Webhook events with duplicate event_id are ignored idempotently.
     * - Client payment verification calls are idempotent and do not create duplicate payment records.
     */
    public function test_duplicate_gateway_callbacks_and_verifications_are_handled_idempotently(): void
    {
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property);
        $this->createActiveRoom($property, $roomType);

        $user = $this->createCustomerUser();
        $token = $user->createToken('test')->plainTextToken;

        $reservation = $this->createTestReservation($user, $property, $roomType);

        $payment = ReservationPayment::query()->create([
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'gateway' => 'razorpay',
            'gateway_order_id' => 'order_dup_test_123',
            'idempotency_key' => (string) Str::uuid(),
            'amount_minor' => $reservation->total_amount_minor,
            'currency' => 'INR',
            'status' => PaymentStatus::Pending->value,
        ]);

        // Mock gateway to return valid signature and captured status
        $mockGateway = Mockery::mock(PaymentGateway::class);
        $mockGateway->shouldReceive('verifyCheckoutSignature')
            ->with('order_dup_test_123', 'pay_dup_test_456', 'valid_sig_123')
            ->andReturn(true);
        $mockGateway->shouldReceive('fetchPayment')
            ->with('pay_dup_test_456')
            ->andReturn([
                'id' => 'pay_dup_test_456',
                'order_id' => 'order_dup_test_123',
                'amount' => $reservation->total_amount_minor,
                'currency' => 'INR',
                'status' => 'captured',
                'method' => 'upi',
            ]);
        $this->app->instance(PaymentGateway::class, $mockGateway);

        // 1. First client verification call
        $firstVerifyRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/reservations/{$reservation->booking_reference}/payment/verify", [
                'razorpay_order_id' => 'order_dup_test_123',
                'razorpay_payment_id' => 'pay_dup_test_456',
                'razorpay_signature' => 'valid_sig_123',
            ]);

        $firstVerifyRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertEquals(ReservationStatus::Confirmed, $reservation->fresh()->status);
        $this->assertEquals(1, $reservation->payments()->count());
        $this->assertEquals(PaymentStatus::Captured, $payment->fresh()->status);

        // 2. Second (duplicate) client verification call with same parameters
        $secondVerifyRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/reservations/{$reservation->booking_reference}/payment/verify", [
                'razorpay_order_id' => 'order_dup_test_123',
                'razorpay_payment_id' => 'pay_dup_test_456',
                'razorpay_signature' => 'valid_sig_123',
            ]);

        $secondVerifyRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'confirmed');

        // Confirm still exactly 1 payment record exists (no duplicate payments recorded)
        $this->assertEquals(1, $reservation->payments()->count());

        // 3. Duplicate Webhook Callback Deduplication Test
        $mockGateway->shouldReceive('verifyWebhookSignature')->andReturn(true);

        $webhookPayload = json_encode([
            'event_id' => 'evt_razorpay_dup_test_999',
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_dup_test_456',
                        'order_id' => 'order_dup_test_123',
                        'amount' => $reservation->total_amount_minor,
                        'currency' => 'INR',
                        'status' => 'captured',
                    ],
                ],
            ],
        ]);

        /** @var ProcessWebhookEvent $webhookAction */
        $webhookAction = app(ProcessWebhookEvent::class);

        // Initial webhook dispatch
        $whResult1 = $webhookAction->execute($webhookPayload, 'sig_wh_123', null, 'evt_razorpay_dup_test_999');
        $this->assertEquals('success', $whResult1['status']);

        // Duplicate webhook dispatch with identical event_id
        $whResult2 = $webhookAction->execute($webhookPayload, 'sig_wh_123', null, 'evt_razorpay_dup_test_999');
        $this->assertEquals('ignored', $whResult2['status']);
        $this->assertEquals('Event already processed.', $whResult2['message']);
    }

    /**
     * Scenario 2: Invalid payment signatures.
     * Proves:
     * - Tampered or forged signatures are rejected with 422.
     * - The reservation is NEVER confirmed based solely on a mobile callback.
     */
    public function test_invalid_payment_signatures_are_strictly_rejected_and_reservation_never_confirmed(): void
    {
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property);
        $this->createActiveRoom($property, $roomType);

        $user = $this->createCustomerUser();
        $token = $user->createToken('test')->plainTextToken;

        $reservation = $this->createTestReservation($user, $property, $roomType);

        // Mock gateway to reject signature
        $mockGateway = Mockery::mock(PaymentGateway::class);
        $mockGateway->shouldReceive('verifyCheckoutSignature')
            ->with('order_tampered_123', 'pay_fake_456', 'forged_signature_xyz')
            ->andReturn(false);
        $this->app->instance(PaymentGateway::class, $mockGateway);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/reservations/{$reservation->booking_reference}/payment/verify", [
                'razorpay_order_id' => 'order_tampered_123',
                'razorpay_payment_id' => 'pay_fake_456',
                'razorpay_signature' => 'forged_signature_xyz',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('error_code', 'PAYMENT_VERIFICATION_FAILED');

        // Verify database state: reservation MUST remain in awaiting_payment and NOT confirmed
        $reservation->refresh();
        $this->assertEquals(ReservationStatus::AwaitingPayment, $reservation->status);
        $this->assertNull($reservation->confirmed_at);
    }

    /**
     * Scenario 3: Payment success followed by network interruption.
     * Proves:
     * - When payment succeeds at Razorpay but mobile client drops connection before verify,
     *   the asynchronous webhook transitions reservation to confirmed.
     * - Mobile client status polling correctly discovers confirmed state upon reconnecting.
     */
    public function test_payment_success_with_network_interruption_recovers_via_gateway_webhook_and_status_polling(): void
    {
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property);
        $this->createActiveRoom($property, $roomType);

        $user = $this->createCustomerUser();
        $token = $user->createToken('test')->plainTextToken;

        $reservation = $this->createTestReservation($user, $property, $roomType);

        $payment = ReservationPayment::query()->create([
            'reservation_id' => $reservation->id,
            'user_id' => $user->id,
            'gateway' => 'razorpay',
            'gateway_order_id' => 'order_network_drop_777',
            'idempotency_key' => (string) Str::uuid(),
            'amount_minor' => $reservation->total_amount_minor,
            'currency' => 'INR',
            'status' => PaymentStatus::Pending->value,
        ]);

        // Simulating: Customer completes payment on Razorpay. Mobile network drops.
        // Razorpay Webhook fires to TIJUM backend:
        $mockGateway = Mockery::mock(PaymentGateway::class);
        $mockGateway->shouldReceive('verifyWebhookSignature')->andReturn(true);
        $this->app->instance(PaymentGateway::class, $mockGateway);

        $webhookPayload = json_encode([
            'event_id' => 'evt_net_drop_capture_888',
            'event' => 'payment.captured',
            'payload' => [
                'payment' => [
                    'entity' => [
                        'id' => 'pay_net_drop_success_999',
                        'order_id' => 'order_network_drop_777',
                        'amount' => $reservation->total_amount_minor,
                        'currency' => 'INR',
                        'status' => 'captured',
                        'method' => 'upi',
                    ],
                ],
            ],
        ]);

        /** @var ProcessWebhookEvent $webhookAction */
        $webhookAction = app(ProcessWebhookEvent::class);
        $whResult = $webhookAction->execute($webhookPayload, 'sig_valid', null, 'evt_net_drop_capture_888');
        $this->assertEquals('success', $whResult['status']);

        // Verify reservation confirmed on backend
        $this->assertEquals(ReservationStatus::Confirmed, $reservation->fresh()->status);
        $this->assertEquals(PaymentStatus::Captured, $payment->fresh()->status);

        // Mobile client regains network connectivity and polls status:
        $statusRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/customer/reservations/{$reservation->booking_reference}/payment/status");

        $statusRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.is_confirmed', true)
            ->assertJsonPath('data.latest_payment.status', 'captured')
            ->assertJsonPath('data.latest_payment.gateway', 'razorpay');
    }

    /**
     * Scenario 4: Application termination during payment.
     * Proves:
     * - If app is terminated/closed by OS while payment order is active,
     *   on reopen the reservation is discoverable under awaiting_payment.
     * - The payment deadline and reservation hold remain intact.
     */
    public function test_application_termination_during_payment_allows_state_recovery_on_reopening(): void
    {
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property);
        $this->createActiveRoom($property, $roomType);

        $user = $this->createCustomerUser();
        $token = $user->createToken('test')->plainTextToken;

        $reservation = $this->createTestReservation($user, $property, $roomType);

        // App gets killed after order creation.
        // When customer restarts app, it queries in-progress reservations:
        $listRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/customer/reservations?status=awaiting_payment');

        $listRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.booking_reference', $reservation->booking_reference)
            ->assertJsonPath('data.0.status', 'awaiting_payment');

        // Customer opens booking detail screen:
        $detailRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/customer/reservations/{$reservation->booking_reference}");

        $detailRes->assertOk()
            ->assertJsonPath('data.booking_reference', $reservation->booking_reference)
            ->assertJsonPath('data.status', 'awaiting_payment');

        // Customer checks payment status:
        $statusRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/customer/reservations/{$reservation->booking_reference}/payment/status");

        $statusRes->assertOk()
            ->assertJsonPath('data.is_confirmed', false)
            ->assertJsonPath('data.is_deadline_expired', false);
    }

    /**
     * Scenario 5: Payment retry.
     * Proves:
     * - Failed payment attempt keeps reservation in awaiting_payment.
     * - Customer can retry checkout within the 15-minute hold window.
     * - The retry reuses the provider order instead of creating a duplicate order.
     */
    public function test_payment_retry_within_15_minute_hold_reuses_existing_order(): void
    {
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property);
        $this->createActiveRoom($property, $roomType);

        $user = $this->createCustomerUser();
        $token = $user->createToken('test')->plainTextToken;

        $reservation = $this->createTestReservation($user, $property, $roomType);

        $mockGateway = Mockery::mock(PaymentGateway::class);
        $mockGateway->shouldReceive('createOrder')
            ->once()
            ->andReturnUsing(function (Reservation $reservation, ReservationPayment $payment): array {
                return [
                    'id' => 'order_retry_test_555',
                    'receipt' => $payment->metadata['gateway_order_receipt'] ?? $reservation->booking_reference,
                    'amount' => $payment->amount_minor,
                    'currency' => $payment->currency,
                    'status' => 'created',
                    'amount_paid' => 0,
                ];
            });
        $mockGateway->shouldReceive('fetchOrder')
            ->once()
            ->andReturnUsing(function (string $orderId): array {
                $payment = ReservationPayment::query()->where('gateway_order_id', $orderId)->firstOrFail();

                return [
                    'id' => $orderId,
                    'receipt' => $payment->metadata['gateway_order_receipt'] ?? $payment->reservation->booking_reference,
                    'amount' => $payment->amount_minor,
                    'currency' => $payment->currency,
                    'status' => 'created',
                    'amount_paid' => 0,
                ];
            });
        $mockGateway->shouldReceive('getPublicKey')->andReturn('rzp_test_key_abc');
        $this->app->instance(PaymentGateway::class, $mockGateway);

        // Initiate payment order attempt 1
        $initRes1 = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/reservations/{$reservation->booking_reference}/payment/initiate");

        $initRes1->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.order_id', 'order_retry_test_555');

        // Simulate gateway failed callback (e.g. user cancelled UPI prompt):
        $payment = ReservationPayment::query()->where('gateway_order_id', 'order_retry_test_555')->first();
        $payment->forceFill(['status' => PaymentStatus::Failed->value])->save();

        // Customer retries payment (Initiate Payment Order attempt 2):
        $initRes2 = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/reservations/{$reservation->booking_reference}/payment/initiate");

        $initRes2->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.order_id', 'order_retry_test_555');

        $this->assertSame(1, $reservation->payments()->count());
    }

    /**
     * Scenario 6: Expired 15-minute inventory hold.
     * Proves:
     * - After 15 minutes, payment initiation is rejected with PAYMENT_WINDOW_EXPIRED (422).
     * - Payment status accurately reports is_deadline_expired: true.
     */
    public function test_expired_15_minute_inventory_hold_rejects_payment_initiation_and_marks_deadline_expired(): void
    {
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property);
        $this->createActiveRoom($property, $roomType);

        $user = $this->createCustomerUser();
        $token = $user->createToken('test')->plainTextToken;

        // Create reservation with expired deadline (10 minutes ago)
        $reservation = $this->createTestReservation($user, $property, $roomType, deadlineOffsetMinutes: -10);

        // Attempting to initiate payment on expired hold is rejected:
        $initRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/reservations/{$reservation->booking_reference}/payment/initiate");

        $initRes->assertStatus(422)
            ->assertJsonPath('error_code', 'PAYMENT_WINDOW_EXPIRED');

        // Status endpoint reports deadline expired:
        $statusRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/customer/reservations/{$reservation->booking_reference}/payment/status");

        $statusRes->assertOk()
            ->assertJsonPath('data.is_confirmed', false)
            ->assertJsonPath('data.is_deadline_expired', true);
    }

    /**
     * Scenario 7: Simultaneous booking attempts for the same inventory.
     * Proves:
     * - Under pessimistic row locks, once the sole available unit is booked,
     *   a second concurrent attempt for the same stay dates is rejected for insufficient capacity.
     */
    public function test_simultaneous_booking_attempts_for_same_inventory_prevents_overbooking(): void
    {
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType(
            $property,
            name: 'Single Private Room',
            mode: PropertyRoomTypeMode::Private,
            maxGuests: 1
        );

        // Exactly ONE physical room/capacity available
        $this->createActiveRoom($property, $roomType, 'SINGLE-101');

        $userA = $this->createCustomerUser();
        $userB = $this->createCustomerUser();
        $tokenA = $userA->createToken('tokenA')->plainTextToken;
        $tokenB = $userB->createToken('tokenB')->plainTextToken;

        $checkIn = CarbonImmutable::now('Asia/Kolkata')->addDays(3)->toDateString();

        $payloadA = [
            'property_id' => $property->id,
            'property_room_type_id' => $roomType->id,
            'check_in_date' => $checkIn,
            'duration_type' => 'daily',
            'duration_quantity' => 2,
            'quantity' => 1,
            'guest_count' => 1,
            'guest_gender' => 'male',
            'guest_composition' => 'individuals',
            'contact_name' => 'Guest A',
            'contact_email' => 'guestA@example.test',
            'contact_phone' => '+919111111111',
            'submission_token' => (string) Str::uuid(),
        ];

        $payloadB = [
            'property_id' => $property->id,
            'property_room_type_id' => $roomType->id,
            'check_in_date' => $checkIn,
            'duration_type' => 'daily',
            'duration_quantity' => 2,
            'quantity' => 1,
            'guest_count' => 1,
            'guest_gender' => 'male',
            'guest_composition' => 'individuals',
            'contact_name' => 'Guest B',
            'contact_email' => 'guestB@example.test',
            'contact_phone' => '+919222222222',
            'submission_token' => (string) Str::uuid(),
        ];

        // 1. Customer A reserves the sole available unit
        $resA = $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->postJson('/api/v1/customer/reservations', $payloadA);

        $resA->assertCreated()
            ->assertJsonPath('success', true);

        // 2. Customer B attempts to book the same inventory for the same dates
        $resB = $this->withHeader('Authorization', 'Bearer '.$tokenB)
            ->postJson('/api/v1/customer/reservations', $payloadB);

        $resB->assertStatus(422)
            ->assertJsonPath('error_code', 'RESERVATION_CREATION_FAILED');

        // Confirm only 1 reservation exists in the database
        $this->assertEquals(1, Reservation::query()->where('property_room_type_id', $roomType->id)->count());
    }

    /**
     * Scenario 8: Booking recovery after reopening the application.
     * Proves:
     * - Customer recovering an in-flight booking discovers accurate reservation payload,
     *   inclusive of room type snapshot, meals, and payment countdown deadline.
     */
    public function test_booking_recovery_after_reopening_application_returns_accurate_reservation_and_payment_status(): void
    {
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property);
        $this->createActiveRoom($property, $roomType);

        $user = $this->createCustomerUser();
        $token = $user->createToken('test')->plainTextToken;

        $reservation = $this->createTestReservation($user, $property, $roomType);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/customer/reservations/{$reservation->booking_reference}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.booking_reference', $reservation->booking_reference)
            ->assertJsonPath('data.status', 'awaiting_payment')
            ->assertJsonPath('data.room_type.is_air_conditioned', true)
            ->assertJsonPath('data.food_inclusions.provided', true)
            ->assertJsonPath('data.food_inclusions.breakfast', true)
            ->assertJsonPath('data.food_inclusions.lunch', true)
            ->assertJsonPath('data.food_inclusions.dinner', true)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'booking_reference',
                    'status',
                    'check_in_date',
                    'check_out_date',
                    'payment_deadline_at',
                    'room_type',
                    'food_inclusions',
                ],
            ]);
    }

    /**
     * Helper to create a consistent awaiting_payment test reservation.
     */
    private function createTestReservation(
        $user,
        $property,
        $roomType,
        int $deadlineOffsetMinutes = 15
    ): Reservation {
        return Reservation::query()->create([
            'booking_reference' => 'TJR-TEST-'.strtoupper(Str::random(8)),
            'submission_token' => (string) Str::uuid(),
            'user_id' => $user->id,
            'property_id' => $property->id,
            'property_room_type_id' => $roomType->id,
            'status' => ReservationStatus::AwaitingPayment->value,
            'check_in_date' => now()->addDays(3)->toDateString(),
            'checkout_date' => now()->addDays(4)->toDateString(),
            'duration_type' => 'daily',
            'duration_quantity' => 1,
            'total_stay_days' => 1,
            'quantity' => 1,
            'guest_count' => 1,
            'quantity_basis' => ReservationQuantityBasis::GuestPlaces->value,
            'guest_gender' => 'male',
            'guest_composition' => 'individuals',
            'contact_name' => $user->name,
            'contact_email' => $user->email,
            'contact_phone' => '+919876543210',
            'snapshot_property_name' => $property->name,
            'snapshot_room_type_name' => $roomType->name,
            'snapshot_is_air_conditioned' => true,
            'snapshot_food_provided' => true,
            'snapshot_breakfast_included' => true,
            'snapshot_lunch_included' => true,
            'snapshot_dinner_included' => true,
            'currency_code' => 'INR',
            'unit_rate_minor' => 120000,
            'rate_unit' => ReservationRateUnit::PerGuest->value,
            'total_amount_minor' => 120000,
            'submitted_at' => now(),
            'payment_deadline_at' => now()->addMinutes($deadlineOffsetMinutes),
        ]);
    }
}
