<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Reconcile any remaining duplicate rows sharing (installation, account) before adding the full unique key.
        $duplicates = DB::table('mobile_devices')
            ->select(['device_installation_id', 'notifiable_type', 'notifiable_id'])
            ->whereNotNull('device_installation_id')
            ->groupBy(['device_installation_id', 'notifiable_type', 'notifiable_id'])
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $group) {
            $keepId = DB::table('mobile_devices')
                ->where('device_installation_id', $group->device_installation_id)
                ->where('notifiable_type', $group->notifiable_type)
                ->where('notifiable_id', $group->notifiable_id)
                ->orderByDesc('is_active')
                ->orderByDesc('last_used_at')
                ->orderByDesc('id')
                ->value('id');

            if ($keepId !== null) {
                DB::table('mobile_devices')
                    ->where('device_installation_id', $group->device_installation_id)
                    ->where('notifiable_type', $group->notifiable_type)
                    ->where('notifiable_id', $group->notifiable_id)
                    ->where('id', '!=', $keepId)
                    ->delete();
            }
        }

        // Prevent duplicate registrations for the same installation + account.
        Schema::table('mobile_devices', function (Blueprint $table): void {
            $table->unique(
                ['device_installation_id', 'notifiable_type', 'notifiable_id'],
                'mobile_devices_unique_installation_account'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mobile_devices', function (Blueprint $table): void {
            $table->dropUnique('mobile_devices_unique_installation_account');
        });
    }
};
