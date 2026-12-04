<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_extensions', function (Blueprint $table): void {
            $table->id();
            $table->string('extension_reference', 64)->unique();
            $table->foreignId('reservation_id')->constrained('reservations')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('property_id')->constrained('properties')->restrictOnDelete();
            $table->foreignId('property_room_type_id')->constrained('property_room_types')->restrictOnDelete();
            $table->unsignedSmallInteger('sequence_number');
            $table->uuid('submission_token')->unique();
            $table->string('status', 32)->default('awaiting_payment');

            $table->date('previous_checkout_date');
            $table->date('new_checkout_date');
            $table->string('duration_type', 32);
            $table->unsignedTinyInteger('duration_quantity')->default(1);
            $table->unsignedSmallInteger('additional_days');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedSmallInteger('guest_count');
            $table->string('quantity_basis', 32);
            $table->string('rate_unit', 32);

            $table->string('currency_code', 8)->default('INR');
            $table->unsignedBigInteger('unit_rate_minor');
            $table->unsignedBigInteger('total_amount_minor');

            $table->boolean('snapshot_food_provided')->default(false);
            $table->boolean('snapshot_breakfast_included')->default(false);
            $table->boolean('snapshot_lunch_included')->default(false);
            $table->boolean('snapshot_dinner_included')->default(false);
            $table->boolean('food_differs_from_original')->default(false);
            $table->string('cancellation_policy_version', 32)->nullable();
            $table->json('cancellation_policy_snapshot')->nullable();

            $table->foreignId('commission_agreement_id')
                ->nullable()
                ->constrained('partner_commission_agreements')
                ->nullOnDelete();
            $table->string('commission_agreement_version', 64)->nullable();
            $table->unsignedInteger('commission_rate_bps')->nullable();
            $table->string('commission_base_type', 32)->nullable();
            $table->unsignedBigInteger('commissionable_base_minor')->nullable();
            $table->unsignedBigInteger('commission_amount_minor')->nullable();
            $table->unsignedBigInteger('commission_tax_amount_minor')->nullable();
            $table->unsignedBigInteger('net_partner_payable_minor')->nullable();
            $table->string('commission_currency', 3)->default('INR');
            $table->string('commission_status', 32)->default('unassigned');

            $table->json('allocated_room_snapshot');
            $table->timestamp('payment_deadline_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->boolean('requires_refund_review')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['reservation_id', 'sequence_number'], 're_res_seq_unique');
            $table->index(['reservation_id', 'status'], 're_res_status_idx');
            $table->index(['property_room_type_id', 'status', 'previous_checkout_date', 'new_checkout_date'], 're_roomtype_window_idx');
            $table->index(['property_id', 'status', 'confirmed_at'], 're_prop_status_confirmed_idx');
            $table->index(['status', 'payment_deadline_at'], 're_status_deadline_idx');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->date('effective_checkout_date')->nullable()->after('checkout_date');
            $table->unsignedSmallInteger('confirmed_extension_days')->default(0)->after('total_stay_days');
            $table->unsignedSmallInteger('confirmed_extensions_count')->default(0)->after('confirmed_extension_days');
            $table->unsignedBigInteger('extended_total_amount_minor')->default(0)->after('total_amount_minor');

            $table->index(['status', 'effective_checkout_date'], 'res_status_eff_checkout_idx');
        });

        Schema::table('reservation_payments', function (Blueprint $table): void {
            $table->string('payment_purpose', 32)->default('initial_booking')->after('user_id');
            $table->foreignId('reservation_extension_id')
                ->nullable()
                ->after('payment_purpose')
                ->constrained('reservation_extensions')
                ->restrictOnDelete();

            $table->index(['reservation_extension_id', 'status'], 'rp_ext_status_idx');
            $table->index(['reservation_id', 'payment_purpose', 'status'], 'rp_res_purpose_status_idx');
        });

        Schema::table('partner_settlement_items', function (Blueprint $table): void {
            $table->foreignId('reservation_extension_id')
                ->nullable()
                ->after('reservation_payment_id')
                ->constrained('reservation_extensions')
                ->restrictOnDelete();
            $table->string('settlement_scope_key', 64)->default('base')->after('item_type');

            // Create replacement composite unique index FIRST so MySQL FK partner_settlement_id stays backed
            $table->unique(
                ['partner_settlement_id', 'reservation_id', 'item_type', 'settlement_scope_key'],
                'settlement_item_scope_unique',
            );
        });

        Schema::table('partner_settlement_items', function (Blueprint $table): void {
            $table->dropUnique('settlement_item_unique');
        });
    }

    public function down(): void
    {
        Schema::table('partner_settlement_items', function (Blueprint $table): void {
            $table->unique(['partner_settlement_id', 'reservation_id', 'item_type'], 'settlement_item_unique');
        });

        Schema::table('partner_settlement_items', function (Blueprint $table): void {
            $table->dropUnique('settlement_item_scope_unique');
            $table->dropConstrainedForeignId('reservation_extension_id');
            $table->dropColumn('settlement_scope_key');
        });

        Schema::table('reservation_payments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reservation_extension_id');
        });

        Schema::table('reservation_payments', function (Blueprint $table): void {
            $table->dropIndex('rp_res_purpose_status_idx');
            $table->dropIndex('rp_ext_status_idx');
            $table->dropColumn('payment_purpose');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropIndex('res_status_eff_checkout_idx');
            $table->dropColumn([
                'effective_checkout_date',
                'confirmed_extension_days',
                'confirmed_extensions_count',
                'extended_total_amount_minor',
            ]);
        });

        Schema::dropIfExists('reservation_extensions');
    }
};
