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
        Schema::table('notification_deliveries', function (Blueprint $table): void {
            $table->timestamp('claimed_at')->nullable()->after('attempts');
            $table->string('claim_token', 64)->nullable()->after('claimed_at');
            $table->timestamp('next_retry_at')->nullable()->after('claim_token');
            $table->json('metadata')->nullable()->after('payload');

            $table->index(['status', 'claimed_at'], 'nd_status_claimed_idx');
            $table->index(['status', 'next_retry_at'], 'nd_status_retry_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notification_deliveries', function (Blueprint $table): void {
            $table->dropIndex('nd_status_claimed_idx');
            $table->dropIndex('nd_status_retry_idx');
            $table->dropColumn(['claimed_at', 'claim_token', 'next_retry_at', 'metadata']);
        });
    }
};
