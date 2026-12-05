<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Notifications\RecoverInterruptedNotificationDeliveries;
use Illuminate\Console\Command;
use Illuminate\Contracts\Console\Isolatable;

class RecoverNotificationDeliveriesCommand extends Command implements Isolatable
{
    protected $signature = 'tijum:recover-notification-deliveries {--lease-seconds=300}';

    protected $description = 'Recover interrupted Sending notification leases and orphaned Queued deliveries safely.';

    public function handle(RecoverInterruptedNotificationDeliveries $recover): int
    {
        $leaseSeconds = max(60, (int) $this->option('lease-seconds'));
        $result = $recover->execute(sendingLeaseSeconds: $leaseSeconds);

        $this->info(sprintf(
            'Recovered notification deliveries: %d requeued, %d failed (max attempts), %d orphaned redispatched.',
            $result['requeued'],
            $result['failed'],
            $result['orphaned_redispatched'],
        ));

        return self::SUCCESS;
    }
}
