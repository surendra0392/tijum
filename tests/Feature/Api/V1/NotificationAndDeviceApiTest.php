<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Actions\Reservations\CreateReservation;
use App\Contracts\PaymentGateway;
use App\Enums\NotificationCategory;
use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Enums\PaymentPurpose;
use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Models\MobileDevice;
use App\Models\NotificationDelivery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Support\ReservationTestHelpers;
use Tests\TestCase;

class NotificationAndDeviceApiTest extends TestCase
{
    use RefreshDatabase;
    use ReservationTestHelpers;

    public function test_customer_can_register_and_unregister_mobile_device(): void
    {
        $user = $this->createCustomerUser();
        $token = $user->createToken('phone')->plainTextToken;

        // Register push token
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/customer/devices/register', [
                'device_installation_id' => 'inst-iphone-test-1234',
                'push_token' => 'ExponentPushToken[xxxxxxxxxxxxxxxxxxxxxx]',
                'platform' => 'ios',
                'app_version' => '1.0.0',
                'device_name' => 'iPhone 15',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.device_installation_id', 'inst-iphone-test-1234');

        $this->assertDatabaseHas('mobile_devices', [
            'device_installation_id' => 'inst-iphone-test-1234',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'platform' => 'ios',
            'is_active' => true,
        ]);

        // Unregister device
        $unregResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/v1/customer/devices/unregister', [
                'device_installation_id' => 'inst-iphone-test-1234',
            ]);

        $unregResponse->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('mobile_devices', [
            'device_installation_id' => 'inst-iphone-test-1234',
            'is_active' => false,
        ]);
    }

    public function test_owner_can_register_mobile_device(): void
    {
        $owner = $this->createActiveOwner();
        $token = $owner->createToken('partner-android')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/owner/devices/register', [
                'device_installation_id' => 'inst-pixel-host-888',
                'push_token' => 'ExponentPushToken[yyyyyyyHostTokenyyyyyyy]',
                'platform' => 'android',
                'app_version' => '1.0.0',
                'device_name' => 'Pixel 9 Host',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('mobile_devices', [
            'device_installation_id' => 'inst-pixel-host-888',
            'notifiable_type' => $owner->getMorphClass(),
            'notifiable_id' => $owner->id,
            'platform' => 'android',
        ]);
    }

    public function test_customer_can_read_and_mark_notifications_as_read(): void
    {
        $user = $this->createCustomerUser();
        $token = $user->createToken('phone')->plainTextToken;

        // Seed an in-app notification
        $delivery = NotificationDelivery::query()->create([
            'event_id' => (string) str()->uuid(),
            'idempotency_key' => (string) str()->uuid(),
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'category' => NotificationCategory::EssentialTransactional->value,
            'channel' => NotificationChannel::InApp->value,
            'template_code' => 'reservation.confirmed.customer',
            'related_reference' => 'TJM-TEST-001',
            'subject' => 'Reservation Confirmed',
            'payload' => [
                'title' => 'Your reservation is confirmed!',
                'body' => 'Host has accepted and payment was verified.',
            ],
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        // Fetch notifications
        $listRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/customer/notifications');

        $listRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $delivery->id)
            ->assertJsonPath('data.0.related_reference', 'TJM-TEST-001')
            ->assertJsonPath('data.0.is_read', false);

        // Mark as read
        $readRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson("/api/v1/customer/notifications/{$delivery->id}/read");

        $readRes->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotNull($delivery->fresh()->read_at);
    }

    public function test_customer_can_get_and_update_notification_preferences(): void
    {
        $user = $this->createCustomerUser();
        $token = $user->createToken('phone')->plainTextToken;

        // 1. Get default notification preferences
        $getRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/customer/notifications/preferences');

        $getRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.channels_available.email', true)
            ->assertJsonPath('data.channels_available.push', true)
            ->assertJsonStructure([
                'data' => [
                    'in_app_operational',
                    'email_operational',
                    'push_operational',
                    'sms_operational',
                    'whatsapp_opted_in',
                    'channels_available' => [
                        'in_app',
                        'email',
                        'push',
                        'sms',
                        'whatsapp',
                    ],
                ],
            ]);

        // 2. Update notification preferences
        $updateRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/customer/notifications/preferences', [
                'in_app_operational' => true,
                'email_operational' => false,
                'push_operational' => false,
            ]);

        $updateRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.in_app_operational', true)
            ->assertJsonPath('data.email_operational', false)
            ->assertJsonPath('data.push_operational', false);
    }

    public function test_owner_can_get_and_update_notification_preferences(): void
    {
        $owner = $this->createActiveOwner();
        $token = $owner->createToken('partner-phone')->plainTextToken;

        $getRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/owner/notifications/preferences');

        $getRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.channels_available.push', true)
            ->assertJsonStructure([
                'data' => [
                    'in_app_operational',
                    'email_operational',
                    'push_operational',
                    'sms_operational',
                    'whatsapp_opted_in',
                    'channels_available' => [
                        'in_app',
                        'email',
                        'push',
                        'sms',
                        'whatsapp',
                    ],
                ],
            ]);

        $updateRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/owner/notifications/preferences', [
                'in_app_operational' => true,
                'email_operational' => false,
                'push_operational' => false,
            ]);

        $updateRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.in_app_operational', true)
            ->assertJsonPath('data.email_operational', false)
            ->assertJsonPath('data.push_operational', false);
    }

    public function test_customer_cannot_access_owner_notification_preferences(): void
    {
        $user = $this->createCustomerUser();
        $token = $user->createToken('customer-phone')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/owner/notifications/preferences')
            ->assertForbidden();
    }

    public function test_notifications_and_unread_count_scope_strictly_to_delivered_or_read(): void
    {
        $user = $this->createCustomerUser();
        $token = $user->createToken('inbox-scope')->plainTextToken;

        $delivered = NotificationDelivery::query()->create([
            'event_id' => (string) str()->uuid(),
            'idempotency_key' => (string) str()->uuid(),
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'category' => NotificationCategory::EssentialTransactional,
            'channel' => NotificationChannel::InApp,
            'template_code' => 'customer.reservation.confirmed.in_app',
            'status' => NotificationDeliveryStatus::Delivered,
            'subject' => 'Delivered Stay Alert',
            'delivered_at' => now(),
        ]);

        NotificationDelivery::query()->create([
            'event_id' => (string) str()->uuid(),
            'idempotency_key' => (string) str()->uuid(),
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'category' => NotificationCategory::EssentialTransactional,
            'channel' => NotificationChannel::InApp,
            'template_code' => 'customer.reservation.submitted.in_app',
            'status' => NotificationDeliveryStatus::Queued,
            'subject' => 'Undelivered Queued Alert',
        ]);

        NotificationDelivery::query()->create([
            'event_id' => (string) str()->uuid(),
            'idempotency_key' => (string) str()->uuid(),
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'category' => NotificationCategory::EssentialTransactional,
            'channel' => NotificationChannel::InApp,
            'template_code' => 'customer.reservation.cancelled.in_app',
            'status' => NotificationDeliveryStatus::Failed,
            'subject' => 'Failed Alert',
        ]);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/customer/notifications/unread-count')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 1);

        $indexRes = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/customer/notifications')
            ->assertOk();

        $this->assertCount(1, $indexRes->json('data'));
        $this->assertSame($delivered->id, $indexRes->json('data.0.id'));
    }

    public function test_logout_deactivates_registered_mobile_device_and_hides_push_tokens(): void
    {
        $user = $this->createCustomerUser();
        $tokenA = $user->createToken('device-a')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->postJson('/api/v1/customer/devices/register', [
                'device_installation_id' => 'logout-dev-1',
                'push_token' => 'ExponentPushToken[LogoutDev1]',
                'platform' => 'android',
            ])
            ->assertOk();

        $device = MobileDevice::query()->where('device_installation_id', 'logout-dev-1')->firstOrFail();
        $serialized = $device->toArray();
        $this->assertArrayNotHasKey('push_token', $serialized);
        $this->assertArrayNotHasKey('push_token_hash', $serialized);

        $this->withHeader('Authorization', 'Bearer '.$tokenA)
            ->postJson('/api/v1/auth/customer/logout', [
                'device_installation_id' => 'logout-dev-1',
            ])
            ->assertOk();

        $this->assertFalse($device->fresh()->is_active);
        $this->assertNotNull($device->fresh()->revoked_at);
    }

    public function test_owner_revoke_all_deactivates_all_registered_mobile_devices(): void
    {
        $owner = $this->createActiveOwner();
        $ownerToken = $owner->createToken('owner-dev-a')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$ownerToken)
            ->postJson('/api/v1/owner/devices/register', [
                'device_installation_id' => 'owner-revoke-dev-1',
                'push_token' => 'ExponentPushToken[OwnerRevoke1]',
                'platform' => 'ios',
            ])
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$ownerToken)
            ->postJson('/api/v1/auth/owner/revoke-all')
            ->assertOk();

        $ownerDevice = MobileDevice::query()->where('device_installation_id', 'owner-revoke-dev-1')->firstOrFail();
        $this->assertFalse($ownerDevice->is_active);
        $this->assertNotNull($ownerDevice->revoked_at);
    }

    public function test_customer_self_service_account_deletion_respects_password_and_history_guards(): void
    {
        $cleanCustomer = $this->createCustomerUser([
            'password' => Hash::make('DeletePass123!'),
        ]);
        $cleanToken = $cleanCustomer->createToken('del-cust')->plainTextToken;

        MobileDevice::query()->create([
            'notifiable_type' => $cleanCustomer->getMorphClass(),
            'notifiable_id' => $cleanCustomer->id,
            'device_installation_id' => 'del-cust-dev',
            'push_token' => 'ExponentPushToken[DelCustDev]',
            'platform' => 'android',
            'is_active' => true,
        ]);

        // Wrong password is rejected
        $this->withHeader('Authorization', 'Bearer '.$cleanToken)
            ->deleteJson('/api/v1/customer/account', ['password' => 'WrongPassword1!'])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'INVALID_PASSWORD');

        // Correct password deletes clean customer & deactivates devices
        $this->withHeader('Authorization', 'Bearer '.$cleanToken)
            ->deleteJson('/api/v1/customer/account', ['password' => 'DeletePass123!'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('users', ['id' => $cleanCustomer->id]);
        $this->assertDatabaseHas('mobile_devices', [
            'device_installation_id' => 'del-cust-dev',
            'is_active' => false,
        ]);

        // Reset Sanctum cached guard before authenticating a second customer in the same test
        $this->app['auth']->forgetGuards();

        // Customer with reservation history is blocked with 422 ACCOUNT_DELETION_BLOCKED
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property);
        $this->createRoom($property, $roomType, 'C1');

        $busyCustomer = $this->createCustomerUser([
            'password' => Hash::make('DeletePass123!'),
        ]);
        app(CreateReservation::class)->execute(
            $busyCustomer,
            $this->validReservationPayload($property, $roomType),
        );
        $busyToken = $busyCustomer->createToken('busy-cust')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$busyToken)
            ->deleteJson('/api/v1/customer/account', ['password' => 'DeletePass123!'])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'ACCOUNT_DELETION_BLOCKED');
    }

    public function test_owner_self_service_account_deletion_respects_password_and_history_guards(): void
    {
        $busyOwner = $this->createActiveOwner([
            'password' => Hash::make('DeletePass123!'),
        ]);
        $this->createBookableProperty($busyOwner);
        $busyOwnerToken = $busyOwner->createToken('busy-owner')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$busyOwnerToken)
            ->deleteJson('/api/v1/owner/account', ['password' => 'DeletePass123!'])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'PARTNER_ACCOUNT_DELETION_BLOCKED');

        // Reset Sanctum cached guard before authenticating a second owner in the same test
        $this->app['auth']->forgetGuards();

        $cleanOwner = $this->createActiveOwner([
            'password' => Hash::make('DeletePass123!'),
        ]);
        $cleanOwnerToken = $cleanOwner->createToken('clean-owner')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$cleanOwnerToken)
            ->deleteJson('/api/v1/owner/account', ['password' => 'DeletePass123!'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('owners', ['id' => $cleanOwner->id]);
    }

    public function test_payment_status_endpoint_reconciles_pending_razorpay_order_from_gateway(): void
    {
        Config::set('tijum.payments.razorpay.key_id', 'rzp_test_cg09');
        Config::set('tijum.payments.razorpay.key_secret', 'rzp_secret_cg09');
        $this->app->forgetInstance(PaymentGateway::class);

        $customer = $this->createCustomerUser();
        $owner = $this->createActiveOwner();
        $property = $this->createBookableProperty($owner);
        $roomType = $this->createBookableRoomType($property);
        $this->createRoom($property, $roomType, '102');

        $reservation = app(CreateReservation::class)->execute(
            $customer,
            $this->validReservationPayload($property, $roomType),
        );

        $payment = $reservation->payments()->create([
            'user_id' => $customer->id,
            'payment_purpose' => PaymentPurpose::InitialBooking->value,
            'gateway' => 'razorpay',
            'gateway_order_id' => 'order_cg09Reconcile01',
            'idempotency_key' => 'idem-reconcile-01',
            'amount_minor' => $reservation->total_amount_minor,
            'currency' => $reservation->currency_code,
            'status' => PaymentStatus::Created,
        ]);

        Http::fake([
            'https://api.razorpay.com/v1/orders/order_cg09Reconcile01/payments' => Http::response([
                'items' => [
                    [
                        'id' => 'pay_cg09Captured01',
                        'order_id' => 'order_cg09Reconcile01',
                        'amount' => $reservation->total_amount_minor,
                        'currency' => $reservation->currency_code,
                        'status' => 'captured',
                    ],
                ],
            ], 200),
        ]);

        $token = $customer->createToken('pay-status')->plainTextToken;
        $res = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/customer/reservations/{$reservation->booking_reference}/payment/status")
            ->assertOk()
            ->assertJsonPath('data.status', ReservationStatus::Confirmed->value)
            ->assertJsonPath('data.is_confirmed', true)
            ->assertJsonPath('data.has_captured_payment', true);

        $this->assertSame(PaymentStatus::Captured, $payment->fresh()->status);
    }
}
