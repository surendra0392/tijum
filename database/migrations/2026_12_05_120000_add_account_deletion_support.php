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
        Schema::table('users', function (Blueprint $table): void {
            $table->timestamp('account_closed_at')->nullable()->after('terms_accepted_at');
        });

        Schema::table('owners', function (Blueprint $table): void {
            $table->timestamp('account_closed_at')->nullable()->after('phone');
        });

        Schema::create('account_deletion_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_reference', 64)->unique();
            $table->string('account_type', 16)->comment('customer or partner');
            $table->unsignedBigInteger('account_id')->nullable()->index('account_deletion_requests_account_id_idx');
            $table->string('requester_email', 255)->nullable();
            $table->string('source', 32)->comment('customer_app, partner_app, web');
            $table->string('status', 32)->default('pending_verification')->comment('pending_verification, pending_obligations, completed, expired');
            $table->json('blocking_reasons')->nullable()->comment('list of blocker objects with code, label, resolution');
            $table->string('verification_token_hash', 128)->nullable()->index('account_deletion_requests_token_idx');
            $table->timestamp('verification_expires_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'verification_expires_at'], 'account_deletion_requests_status_expires_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('account_deletion_requests');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('account_closed_at');
        });

        Schema::table('owners', function (Blueprint $table): void {
            $table->dropColumn('account_closed_at');
        });
    }
};
