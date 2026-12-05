<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\NotificationCategory;
use App\Enums\NotificationChannel;
use App\Enums\NotificationDeliveryStatus;
use App\Exceptions\RetryableNotificationException;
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
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Jobs\SyncJob;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class SendNotificationDeliveryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    private ?string $activeClaimToken = null;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function __construct(
        public readonly NotificationDelivery $delivery
    ) {
        $isHighPriority = $delivery->category === NotificationCategory::EssentialTransactional
            || str_contains($delivery->template_code, 'auth.')
            || str_contains($delivery->template_code, 'security')
            || str_contains($delivery->template_code, 'payment')
            || str_contains($delivery->template_code, 'refund')
            || str_contains($delivery->template_code, 'urgent');

        $queueName = $isHighPriority
            ? (string) config('tijum.notifications.high_priority_queue', config('tijum.notifications.queue', 'notifications'))
            : (string) config('tijum.notifications.queue', 'notifications');

        $this->onQueue($queueName);
    }

    public function handle(
        NotificationTemplateRegistry $registry,
        InAppDatabaseChannel $inAppChannel,
        EmailNotificationChannel $emailChannel,
        SmsGatewayManager $smsManager,
        WhatsAppCloudApiChannel $whatsAppChannel,
        PushNotificationChannel $pushChannel,
        WebPushChannel $webPushChannel
    ): void {
        $claimToken = (string) Str::uuid();

        $claimed = NotificationDelivery::query()
            ->whereKey($this->delivery->id)
            ->whereIn('status', [
                NotificationDeliveryStatus::Queued->value,
                NotificationDeliveryStatus::Retrying->value,
            ])
            ->update([
                'status' => NotificationDeliveryStatus::Sending->value,
                'attempts' => DB::raw('attempts + 1'),
                'claimed_at' => now(),
                'claim_token' => $claimToken,
                'next_retry_at' => null,
            ]);

        if ($claimed === 0) {
            return;
        }

        $this->activeClaimToken = $claimToken;

        $delivery = $this->delivery->fresh();
        if ($delivery === null) {
            return;
        }
        $delivery->activeClaimToken = $claimToken;

        $template = $registry->get($delivery->template_code);
        if ($template === null) {
            $delivery->applyOutcome([
                'status' => NotificationDeliveryStatus::Failed,
                'error_code' => 'TEMPLATE_NOT_FOUND',
                'error_description' => "Template code '{$delivery->template_code}' was not found in registry.",
                'failed_at' => now(),
            ]);

            return;
        }

        $rendered = $template->render($delivery->payload ?? []);

        if (! $rendered['is_valid']) {
            $sanitizedSummary = Str::limit(implode(' ', $rendered['validation_errors']), 500);

            Log::error('Notification template validation failed before dispatch.', [
                'delivery_id' => $delivery->id,
                'template_code' => $delivery->template_code,
                'missing_variables' => $rendered['missing_variables'],
            ]);

            $delivery->applyOutcome([
                'status' => NotificationDeliveryStatus::Failed,
                'error_code' => 'TEMPLATE_VARIABLE_MISSING',
                'error_description' => $sanitizedSummary,
                'failed_at' => now(),
            ]);

            return;
        }

        $canRetry = $this->canRetryOnQueue($delivery);

        // Heartbeat: renew the lease before slow provider calls so recovery
        // does not misclassify a live worker as stale.
        $this->renewLease($delivery);

        try {
            match ($delivery->channel) {
                NotificationChannel::InApp => $inAppChannel->send($delivery, $rendered),
                NotificationChannel::Email => $emailChannel->send($delivery, $rendered, throwOnRetryable: $canRetry),
                NotificationChannel::Sms => $smsManager->send($delivery, $template, $rendered, throwOnRetryable: $canRetry),
                NotificationChannel::WhatsApp => $whatsAppChannel->send($delivery, $template, $rendered),
                NotificationChannel::Push => $this->dispatchPushChannels($delivery, $rendered, $pushChannel, $webPushChannel, $canRetry),
            };
        } catch (RetryableNotificationException $retryable) {
            if (! $canRetry) {
                $delivery->applyOutcome([
                    'status' => NotificationDeliveryStatus::Failed,
                    'provider' => $retryable->provider,
                    'error_code' => $retryable->errorCode,
                    'error_description' => Str::limit($retryable->errorDescription, 500),
                    'failed_at' => now(),
                ]);

                return;
            }

            $backoffSteps = $this->backoff();
            $delay = $retryable->retryAfterSeconds
                ?? $backoffSteps[max(0, min(count($backoffSteps) - 1, $delivery->attempts - 1))];

            $updated = $delivery->applyOutcome([
                'status' => NotificationDeliveryStatus::Retrying,
                'provider' => $retryable->provider,
                'error_code' => $retryable->errorCode,
                'error_description' => Str::limit($retryable->errorDescription, 500),
                'next_retry_at' => now()->addSeconds($delay),
            ]);

            if ($updated) {
                $this->activeClaimToken = null;
                $this->release($delay);
            }
        }
    }

    private function canRetryOnQueue(NotificationDelivery $delivery): bool
    {
        if ($delivery->attempts >= $this->tries) {
            return false;
        }

        if ($this->job === null || $this->job instanceof SyncJob) {
            return false;
        }

        return config('queue.default') !== 'sync';
    }

    /**
     * Dispatch native Expo mobile push and browser Web Push notifications while keeping stores isolated.
     *
     * @param  array{title: string, body: string, subject: ?string, safe_variables: array<string, string>}  $rendered
     */
    private function dispatchPushChannels(
        NotificationDelivery $delivery,
        array $rendered,
        PushNotificationChannel $pushChannel,
        WebPushChannel $webPushChannel,
        bool $throwOnRetryable,
    ): void {
        $hasExpoDevices = MobileDevice::query()
            ->where('notifiable_type', $delivery->notifiable_type)
            ->where('notifiable_id', $delivery->notifiable_id)
            ->active()
            ->whereNotNull('push_token')
            ->exists();

        if ($hasExpoDevices) {
            $pushChannel->send($delivery, $rendered, throwOnRetryable: $throwOnRetryable);
        }

        $hasWebPush = WebPushSubscription::query()
            ->where('notifiable_type', $delivery->notifiable_type)
            ->where('notifiable_id', $delivery->notifiable_id)
            ->active()
            ->exists();

        if ($hasWebPush) {
            // Preserve Expo ticket/status tracking when mobile push devices also exist for this delivery.
            $webPushChannel->send($delivery, $rendered, updateDeliveryStatus: ! $hasExpoDevices, throwOnRetryable: $throwOnRetryable);
        }

        if (! $hasExpoDevices && ! $hasWebPush) {
            $pushChannel->send($delivery, $rendered, throwOnRetryable: $throwOnRetryable);
        }
    }

    /**
     * Renew the delivery lease by updating claimed_at. This prevents the
     * recovery command from misclassifying a live, long-running worker as stale.
     */
    private function renewLease(NotificationDelivery $delivery): void
    {
        if ($this->activeClaimToken === null) {
            return;
        }

        NotificationDelivery::query()
            ->whereKey($delivery->id)
            ->where('status', NotificationDeliveryStatus::Sending->value)
            ->where('claim_token', $this->activeClaimToken)
            ->update(['claimed_at' => now()]);
    }

    public function failed(?Throwable $exception): void
    {
        if ($this->activeClaimToken === null) {
            return; // A reconstructed queue job has no lease. Scheduled recovery owns stale claims.
        }

        $delivery = NotificationDelivery::query()->whereKey($this->delivery->id)->first();
        if (! $delivery instanceof NotificationDelivery) {
            return;
        }

        $delivery->activeClaimToken = $this->activeClaimToken;
        $delivery->applyOutcome([
            'status' => NotificationDeliveryStatus::Failed,
            'error_code' => 'QUEUE_JOB_FAILED',
            'error_description' => substr($exception?->getMessage() ?? 'Max queue retry attempts exhausted', 0, 500),
            'failed_at' => now(),
            'claim_token' => null,
            'claimed_at' => null,
            'next_retry_at' => null,
        ]);
    }
}
