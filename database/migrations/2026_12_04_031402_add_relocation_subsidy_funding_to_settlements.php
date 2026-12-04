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
        Schema::table('partner_settlement_items', function (Blueprint $table): void {
            $table->foreignId('platform_relocation_subsidy_id')->nullable()->constrained(indexName: 'psi_relocation_subsidy_fk')->restrictOnDelete();
        });

        Schema::table('provider_transfers', function (Blueprint $table): void {
            $table->unsignedBigInteger('reservation_payment_id')->nullable()->change();
            $table->foreignId('platform_relocation_subsidy_id')->nullable()->constrained(indexName: 'pt_relocation_subsidy_fk')->restrictOnDelete();
            $table->string('gateway_source_account_id', 64)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('partner_settlement_items')->whereNotNull('platform_relocation_subsidy_id')->exists()
            || DB::table('provider_transfers')->whereNotNull('platform_relocation_subsidy_id')->exists()) {
            throw new RuntimeException('Cannot remove relocation funding columns while settlement funding records exist.');
        }

        Schema::table('provider_transfers', function (Blueprint $table): void {
            $table->dropForeign('pt_relocation_subsidy_fk');
            $table->dropColumn(['platform_relocation_subsidy_id', 'gateway_source_account_id']);
            $table->unsignedBigInteger('reservation_payment_id')->nullable(false)->change();
        });

        Schema::table('partner_settlement_items', function (Blueprint $table): void {
            $table->dropForeign('psi_relocation_subsidy_fk');
            $table->dropColumn('platform_relocation_subsidy_id');
        });
    }
};
