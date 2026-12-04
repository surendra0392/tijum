<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->string('fulfillment_status', 32)->nullable()->after('status')->index();

            $table->timestamp('early_check_in_approved_at')->nullable()->after('requested_arrival_time');
            $table->string('early_check_in_approved_by_type', 32)->nullable()->after('early_check_in_approved_at');
            $table->unsignedBigInteger('early_check_in_approved_by_id')->nullable()->after('early_check_in_approved_by_type');

            $table->boolean('early_departure')->default(false)->after('checkout_notes');
            $table->string('departure_classification', 32)->nullable()->after('early_departure');
            $table->text('departure_reason')->nullable()->after('departure_classification');

            $table->timestamp('no_show_reported_at')->nullable()->after('departure_reason')->index();
            $table->string('no_show_reported_by_type', 32)->nullable()->after('no_show_reported_at');
            $table->unsignedBigInteger('no_show_reported_by_id')->nullable()->after('no_show_reported_by_type');
            $table->text('no_show_reason')->nullable()->after('no_show_reported_by_id');
            $table->timestamp('no_show_confirmed_at')->nullable()->after('no_show_reason');
            $table->foreignId('no_show_confirmed_by_admin_id')
                ->nullable()
                ->after('no_show_confirmed_at')
                ->constrained('admins')
                ->nullOnDelete();

            $table->text('fulfillment_review_reason')->nullable()->after('no_show_confirmed_by_admin_id');
            $table->timestamp('fulfillment_corrected_at')->nullable()->after('fulfillment_review_reason');
            $table->foreignId('fulfillment_corrected_by_admin_id')
                ->nullable()
                ->after('fulfillment_corrected_at')
                ->constrained('admins')
                ->nullOnDelete();

            $table->index(
                ['status', 'fulfillment_status', 'check_in_date', 'checkout_date'],
                'res_fulfillment_status_dates_idx',
            );
        });

        // Non-fabricating historical backfill from verified recorded attendance timestamps only.
        DB::table('reservations')
            ->whereNotNull('checked_out_at')
            ->update(['fulfillment_status' => 'checked_out']);

        DB::table('reservations')
            ->whereNotNull('checked_in_at')
            ->whereNull('checked_out_at')
            ->update(['fulfillment_status' => 'checked_in']);

        Schema::create('reservation_fulfillment_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->string('event_type', 64);
            $table->string('previous_status', 32)->nullable();
            $table->string('new_status', 32)->nullable();
            $table->string('actor_type', 32);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->string('idempotency_key', 128)->nullable();
            $table->timestamp('created_at');

            $table->index(['reservation_id', 'created_at'], 'res_fulfillment_events_res_created_idx');
            $table->index(['event_type', 'created_at'], 'res_fulfillment_events_type_created_idx');
            $table->unique(['reservation_id', 'idempotency_key'], 'res_fulfillment_events_idemp_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_fulfillment_events');

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropIndex('res_fulfillment_status_dates_idx');
            $table->dropIndex(['fulfillment_status']);
            $table->dropIndex(['no_show_reported_at']);
            $table->dropConstrainedForeignId('no_show_confirmed_by_admin_id');
            $table->dropConstrainedForeignId('fulfillment_corrected_by_admin_id');
            $table->dropColumn([
                'fulfillment_status',
                'early_check_in_approved_at',
                'early_check_in_approved_by_type',
                'early_check_in_approved_by_id',
                'early_departure',
                'departure_classification',
                'departure_reason',
                'no_show_reported_at',
                'no_show_reported_by_type',
                'no_show_reported_by_id',
                'no_show_reason',
                'no_show_confirmed_at',
                'fulfillment_review_reason',
                'fulfillment_corrected_at',
            ]);
        });
    }
};
