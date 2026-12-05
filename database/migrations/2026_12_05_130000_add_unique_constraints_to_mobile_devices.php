<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Prevent duplicate active registrations for the same installation + account.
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
