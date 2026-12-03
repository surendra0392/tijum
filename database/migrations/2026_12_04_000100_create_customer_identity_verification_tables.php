<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_identity_verifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('verification_reference', 40)->unique();
            $table->string('provider', 40)->index();
            $table->string('verification_method', 40)->index();
            $table->string('document_type', 40)->nullable()->index();
            $table->string('status', 32)->index();
            $table->string('provider_reference', 120)->nullable()->index();
            $table->text('verified_name_encrypted')->nullable();
            $table->string('masked_identifier', 32)->nullable();
            $table->string('identifier_hash', 64)->nullable()->index();
            $table->string('issuer_name', 120)->nullable();
            $table->string('evidence_reference', 120)->nullable();
            $table->timestamp('verified_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->boolean('reverification_required')->default(false)->index();
            $table->string('reverification_reason', 255)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->text('revocation_reason')->nullable();
            $table->foreignId('reviewed_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('manual_review_notes')->nullable();
            $table->string('last_sanitized_error_code', 64)->nullable();
            $table->string('last_sanitized_error_message', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('customer_verification_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('verification_id')->constrained('customer_identity_verifications')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('attempt_reference', 48)->unique();
            $table->string('idempotency_key', 100)->unique();
            $table->string('callback_state_hash', 64)->nullable()->unique();
            $table->string('provider', 40);
            $table->string('verification_method', 40);
            $table->string('document_type', 40);
            $table->string('provider_session_id', 120)->nullable()->index();
            $table->text('hosted_url_encrypted')->nullable();
            $table->string('return_url', 500)->nullable();
            $table->string('status', 32)->index();
            $table->string('sanitized_error_code', 64)->nullable();
            $table->string('sanitized_error_message', 255)->nullable();
            $table->unsignedSmallInteger('retry_count')->default(0);
            $table->timestamp('initiated_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();

            $table->index(['user_id', 'status'], 'cva_user_status_idx');
        });

        Schema::create('customer_kyc_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('attempt_id')->nullable()->constrained('customer_verification_attempts')->nullOnDelete();
            $table->string('purpose', 120);
            $table->string('consent_version', 24);
            $table->string('privacy_notice_version', 24);
            $table->string('document_type', 40);
            $table->string('verification_method', 40);
            $table->boolean('accepted')->default(true);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('consented_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->string('withdrawal_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'consented_at'], 'ckc_user_consented_idx');
        });

        Schema::create('customer_kyc_webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 40);
            $table->string('provider_event_id', 120);
            $table->string('event_type', 80)->index();
            $table->string('attempt_reference', 48)->nullable()->index();
            $table->string('provider_session_id', 120)->nullable()->index();
            $table->string('processing_status', 32)->default('received')->index();
            $table->json('sanitized_metadata')->nullable();
            $table->string('sanitized_error', 255)->nullable();
            $table->timestamp('provider_event_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'provider_event_id'], 'ckwe_provider_event_unique');
        });

        Schema::create('customer_kyc_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('verification_id')->constrained('customer_identity_verifications')->cascadeOnDelete();
            $table->foreignId('attempt_id')->nullable()->constrained('customer_verification_attempts')->nullOnDelete();
            $table->string('event_type', 64)->index();
            $table->string('previous_status', 32)->nullable();
            $table->string('new_status', 32)->nullable();
            $table->string('actor_type', 32);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_name', 150)->nullable();
            $table->text('reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['verification_id', 'created_at'], 'cke_verif_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_kyc_events');
        Schema::dropIfExists('customer_kyc_webhook_events');
        Schema::dropIfExists('customer_kyc_consents');
        Schema::dropIfExists('customer_verification_attempts');
        Schema::dropIfExists('customer_identity_verifications');
    }
};
