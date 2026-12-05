<?php

use App\Actions\Payments\ReconcilePaymentRefund;
use App\Services\Payments\RazorpayRouteService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tijum:expire-reservations')->everyMinute()->withoutOverlapping();
Schedule::command('tijum:send-notification-reminders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('tijum:recover-notification-deliveries')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('tijum:publish-scheduled-content')->everyMinute()->withoutOverlapping();
Schedule::command('tijum:rewards:process-expiry')->dailyAt('00:05')->withoutOverlapping();
Schedule::command('tijum:rewards:qualify-pending')->hourly()->withoutOverlapping();
Schedule::command('tijum:poll-push-receipts')->everyTenMinutes()->withoutOverlapping();
Schedule::command('tijum:kyc:maintain')->everyTenMinutes()->withoutOverlapping();

$paymentRecoveryEnabled = fn (): bool => app(ReconcilePaymentRefund::class)->gatewayMode() !== null;
$routeRecoveryEnabled = fn (): bool => app(RazorpayRouteService::class)->canTransfer();

foreach ([
    'tijum:reconcile-payment-events' => $paymentRecoveryEnabled,
    'tijum:reconcile-refunds' => $paymentRecoveryEnabled,
    'tijum:reconcile-route-transfers' => $routeRecoveryEnabled,
] as $command => $enabled) {
    Schedule::command($command)
        ->everyTenMinutes()
        ->withoutOverlapping()
        ->when($enabled)
        ->runInBackground()
        ->onFailure(fn () => Log::warning('Scheduled payment reconciliation finished with unresolved work.', ['command' => $command]));
}
