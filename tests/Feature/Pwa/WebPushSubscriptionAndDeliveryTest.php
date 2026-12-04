<?php

declare(strict_types=1);

namespace Tests\Feature\Pwa;

use App\Enums\NotificationCategory;
use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Jobs\SendNotificationDeliveryJob;
use App\Models\MobileDevice;
use App\Models\NotificationDelivery;
use App\Models\WebPushSubscription;
use App\Services\Notifications\Channels\EmailNotificationChannel;
use App\Services\Notifications\Channels\InAppDatabaseChannel;
use App\Services\Notifications\Channels\PushNotificationChannel;
use App\Services\Notifications\Channels\SmsGatewayManager;
use App\Services\Notifications\Channels\WebPushChannel;
use App\Services\Notifications\Channels\WhatsAppCloudApiChannel;
use App\Services\Notifications\Templates\NotificationTemplateRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\Support\NotificationTestHelpers;
use Tests\TestCase;

class WebPushSubscriptionAndDeliveryTest extends TestCase
{
    use NotificationTestHelpers, RefreshDatabase;

    /**
     * @return array{public: string, private: string}
     */
    private function generateP256KeyPair(): array
    {
        $key = openssl_pkey_new([
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ]);

        $this->assertNotFalse($key);
        $details = openssl_pkey_get_details($key);
        $this->assertIsArray($details);

        $ec = $details['ec'] ?? [];
        $x = str_pad((string) $ec['x'], 32, "\x00", STR_PAD_LEFT);
        $y = str_pad((string) $ec['y'], 32, "\x00", STR_PAD_LEFT);
        $d = str_pad((string) $ec['d'], 32, "\x00", STR_PAD_LEFT);

        return [
            'public' => rtrim(strtr(base64_encode("\x04".$x.$y), '+/', '-_'), '='),
            'private' => rtrim(strtr(base64_encode($d), '+/', '-_'), '='),
        ];
    }

    public function test_web_push_rejects_an_unapproved_provider(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer)->postJson('/notifications/push-subscriptions', [
            'endpoint' => 'https://unapproved.example.test/subscription',
            'keys' => [
                'p256dh' => $this->generateP256KeyPair()['public'],
                'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('endpoint');

        $this->assertDatabaseCount('web_push_subscriptions', 0);
    }

    public function test_unauthenticated_requests_cannot_subscribe_to_web_push(): void
    {
        $payload = [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/guest-sub-1',
            'keys' => [
                'p256dh' => $this->generateP256KeyPair()['public'],
                'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
            ],
        ];

        $this->postJson('/notifications/push-subscriptions', $payload)->assertUnauthorized();
        $this->postJson('/owner/notifications/push-subscriptions', $payload)->assertUnauthorized();
        $this->postJson('/admin/notifications/push-subscriptions', $payload)->assertUnauthorized();
    }

    public function test_customer_owner_and_admin_subscriptions_are_isolated_from_mobile_devices(): void
    {
        $customer = $this->createCustomer();
        $owner = $this->createPartner();
        $admin = $this->createAdminUser();

        $customerKeys = $this->generateP256KeyPair();
        $ownerKeys = $this->generateP256KeyPair();
        $adminKeys = $this->generateP256KeyPair();

        $customerEndpoint = 'https://fcm.googleapis.com/fcm/send/customer/sub-1';
        $ownerEndpoint = 'https://fcm.googleapis.com/fcm/send/owner/sub-1';
        $adminEndpoint = 'https://fcm.googleapis.com/fcm/send/admin/sub-1';

        $this->actingAs($customer, 'web')
            ->postJson('/notifications/push-subscriptions', [
                'endpoint' => $customerEndpoint,
                'keys' => [
                    'p256dh' => $customerKeys['public'],
                    'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
                ],
                'content_encoding' => 'aes128gcm',
            ])
            ->assertOk()
            ->assertJson(['subscribed' => true]);

        $this->actingAs($owner, 'owner')
            ->postJson('/owner/notifications/push-subscriptions', [
                'endpoint' => $ownerEndpoint,
                'keys' => [
                    'p256dh' => $ownerKeys['public'],
                    'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
                ],
            ])
            ->assertOk()
            ->assertJson(['subscribed' => true]);

        $this->actingAs($admin, 'admin')
            ->postJson('/admin/notifications/push-subscriptions', [
                'endpoint' => $adminEndpoint,
                'keys' => [
                    'p256dh' => $adminKeys['public'],
                    'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
                ],
            ])
            ->assertOk()
            ->assertJson(['subscribed' => true]);

        // Subscriptions remain isolated from native Expo mobile_devices
        $this->assertSame(0, MobileDevice::query()->count());
        $this->assertSame(3, WebPushSubscription::query()->active()->count());

        // Cross-actor delete does not revoke another guard's subscription
        $this->actingAs($owner, 'owner')
            ->deleteJson('/owner/notifications/push-subscriptions', [
                'endpoint' => $customerEndpoint,
            ])
            ->assertOk();

        $this->assertTrue(
            WebPushSubscription::query()
                ->where('endpoint_hash', hash('sha256', $customerEndpoint))
                ->value('is_active')
        );

        // Customer unsubscribing their own endpoint revokes only their subscription
        $this->actingAs($customer, 'web')
            ->deleteJson('/notifications/push-subscriptions', [
                'endpoint' => $customerEndpoint,
            ])
            ->assertOk()
            ->assertJson(['subscribed' => false]);

        $this->assertFalse(
            WebPushSubscription::query()
                ->where('endpoint_hash', hash('sha256', $customerEndpoint))
                ->value('is_active')
        );
    }

    public function test_web_push_channel_encrypts_payload_signs_vapid_jwt_and_revokes_gone_subscriptions(): void
    {
        $vapidKeys = $this->generateP256KeyPair();
        $subscriberKeys = $this->generateP256KeyPair();

        Config::set('tijum.notifications.channels.web_push.enabled', true);
        Config::set('tijum.notifications.channels.web_push.vapid_public_key', $vapidKeys['public']);
        Config::set('tijum.notifications.channels.web_push.vapid_private_key', $vapidKeys['private']);
        Config::set('tijum.notifications.channels.web_push.vapid_subject', 'mailto:notifications@tijum.com');

        $customer = $this->createCustomer();
        $subscription = WebPushSubscription::query()->create([
            'notifiable_type' => $customer->getMorphClass(),
            'notifiable_id' => $customer->id,
            'endpoint_hash' => hash('sha256', 'https://updates.push.services.mozilla.com/wpush/v2/test-sub-1'),
            'endpoint' => 'https://updates.push.services.mozilla.com/wpush/v2/test-sub-1',
            'public_key' => $subscriberKeys['public'],
            'auth_token' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
            'content_encoding' => 'aes128gcm',
            'is_active' => true,
        ]);

        Http::fake([
            'https://updates.push.services.mozilla.com/*' => Http::sequence()
                ->push('', 201)
                ->push('', 410),
        ]);

        $delivery = NotificationDelivery::query()->create([
            'event_id' => (string) str()->uuid(),
            'idempotency_key' => 'wp_test_'.str()->random(8),
            'notifiable_type' => $customer->getMorphClass(),
            'notifiable_id' => $customer->id,
            'category' => NotificationCategory::EssentialTransactional->value,
            'channel' => NotificationChannel::Push->value,
            'template_code' => 'reservation.confirmed.customer',
            'subject' => 'Booking Confirmed',
            'payload' => [
                'action_url' => '/reservations/1',
                'otp_code' => '999999',
                'secret' => 'do-not-ship',
            ],
            'status' => NotificationDeliveryStatus::Queued,
        ]);

        $channel = new WebPushChannel;
        $sent = $channel->send($delivery, [
            'title' => 'Booking Confirmed',
            'body' => 'Your stay at Green Valley is confirmed.',
            'subject' => 'Booking Confirmed',
            'safe_variables' => [],
        ]);

        $this->assertTrue($sent);

        $delivery->refresh();
        $this->assertEquals(NotificationDeliveryStatus::Delivered, $delivery->status);
        $this->assertSame('web_push', $delivery->provider);

        Http::assertSent(function (ClientRequest $request) use ($vapidKeys): bool {
            $authHeader = $request->header('Authorization')[0] ?? '';
            $encodingHeader = $request->header('Content-Encoding')[0] ?? '';

            return $encodingHeader === 'aes128gcm'
                && str_contains($authHeader, 'vapid t=')
                && str_contains($authHeader, ", k={$vapidKeys['public']}")
                && strlen($request->body()) > 65;
        });

        // Second request simulates 410 Gone from push gateway and revokes subscription
        $secondDelivery = NotificationDelivery::query()->create([
            'event_id' => (string) str()->uuid(),
            'idempotency_key' => 'wp_test_gone_'.str()->random(8),
            'notifiable_type' => $customer->getMorphClass(),
            'notifiable_id' => $customer->id,
            'category' => NotificationCategory::EssentialTransactional->value,
            'channel' => NotificationChannel::Push->value,
            'template_code' => 'reservation.confirmed.customer',
            'status' => NotificationDeliveryStatus::Queued,
        ]);

        $sentAgain = $channel->send($secondDelivery, [
            'title' => 'Booking Update',
            'body' => 'Update for reservation.',
            'subject' => 'Booking Update',
            'safe_variables' => [],
        ]);

        $this->assertFalse($sentAgain);
        $subscription->refresh();
        $this->assertFalse($subscription->is_active);
        $this->assertNotNull($subscription->revoked_at);
    }

    public function test_send_notification_delivery_job_dispatches_web_push_without_breaking_expo_or_disabled_sms_whatsapp(): void
    {
        $vapidKeys = $this->generateP256KeyPair();
        $subscriberKeys = $this->generateP256KeyPair();

        Config::set('tijum.notifications.channels.web_push.enabled', true);
        Config::set('tijum.notifications.channels.web_push.vapid_public_key', $vapidKeys['public']);
        Config::set('tijum.notifications.channels.web_push.vapid_private_key', $vapidKeys['private']);
        Config::set('tijum.notifications.channels.sms.enabled', false);
        Config::set('tijum.notifications.channels.whatsapp.enabled', false);

        $customer = $this->createCustomer();
        WebPushSubscription::query()->create([
            'notifiable_type' => $customer->getMorphClass(),
            'notifiable_id' => $customer->id,
            'endpoint_hash' => hash('sha256', 'https://fcm.googleapis.com/fcm/send/job-test-1'),
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/job-test-1',
            'public_key' => $subscriberKeys['public'],
            'auth_token' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
            'content_encoding' => 'aes128gcm',
            'is_active' => true,
        ]);

        Http::fake([
            'https://fcm.googleapis.com/*' => Http::response('', 201),
        ]);

        $delivery = NotificationDelivery::query()->create([
            'event_id' => (string) str()->uuid(),
            'idempotency_key' => 'wp_job_'.str()->random(8),
            'notifiable_type' => $customer->getMorphClass(),
            'notifiable_id' => $customer->id,
            'category' => NotificationCategory::EssentialTransactional->value,
            'channel' => NotificationChannel::Push->value,
            'template_code' => 'customer.reservation.confirmed.push',
            'payload' => [
                'customer_name' => $customer->name,
                'booking_reference' => 'TIJ-PWA-001',
                'property_name' => 'Palm Stay',
                'room_type' => 'Private Studio',
                'check_in_date' => '25 Nov 2026',
                'checkout_date' => '27 Nov 2026',
                'amount' => '₹4,500.00',
                'action_url' => '/reservations/1',
            ],
            'status' => NotificationDeliveryStatus::Queued,
        ]);

        $job = new SendNotificationDeliveryJob($delivery);
        $job->handle(
            app(NotificationTemplateRegistry::class),
            app(InAppDatabaseChannel::class),
            app(EmailNotificationChannel::class),
            app(SmsGatewayManager::class),
            app(WhatsAppCloudApiChannel::class),
            app(PushNotificationChannel::class),
            app(WebPushChannel::class),
        );

        $delivery->refresh();
        $this->assertEquals(NotificationDeliveryStatus::Delivered, $delivery->status);
        $this->assertSame('web_push', $delivery->provider);
        $this->assertFalse((bool) config('tijum.notifications.channels.sms.enabled'));
        $this->assertFalse((bool) config('tijum.notifications.channels.whatsapp.enabled'));
    }
}
