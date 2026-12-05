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

Schedule::command('tijum:expire-reservations')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('tijum:send-notification-reminders')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('tijum:recover-notification-deliveries')->everyFiveMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('tijum:publish-scheduled-content')->everyMinute()->withoutOverlapping()->onOneServer();
Schedule::command('tijum:rewards:process-expiry')->dailyAt('00:05')->withoutOverlapping()->onOneServer();
Schedule::command('tijum:rewards:qualify-pending')->hourly()->withoutOverlapping()->onOneServer();
Schedule::command('tijum:poll-push-receipts')->everyTenMinutes()->withoutOverlapping()->onOneServer();
Schedule::command('tijum:kyc:maintain')->everyTenMinutes()->withoutOverlapping()->onOneServer();

$paymentRecoveryEnabled = fn (): bool => app(ReconcilePaymentRefund::class)->gatewayMode() !== null;
$routeRecoveryEnabled = fn (): bool => app(RazorpayRouteService::class)->canTransfer();

foreach ([
    'tijum:reconcile-payment-events' => $paymentRecoveryEnabled,
    'tijum:reconcile-refunds' => $paymentRecoveryEnabled,
    'tijum:reconcile-route-transfers' => $routeRecoveryEnabled,
    'tijum:process-account-deletion-requests' => true,
] as $command => $enabled) {
    Schedule::command($command)
        ->everyTenMinutes()
        ->withoutOverlapping()
        ->onOneServer()
        ->when($enabled)
        ->runInBackground()
        ->onFailure(fn () => Log::warning('Scheduled command finished with unresolved work.', ['command' => $command]));
}
