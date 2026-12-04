<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_protection_cases', function (Blueprint $table): void {
            $table->string('fault_attribution', 32)->default('unassessed')->after('status');
            $table->foreignId('fault_verified_by_admin_id')
                ->nullable()
                ->after('fault_attribution')
                ->constrained('admins')
                ->nullOnDelete();
            $table->timestamp('fault_verified_at')->nullable()->after('fault_verified_by_admin_id');

            $table->index(['property_id', 'status', 'fault_attribution'], 'cpc_prop_status_attr_idx');
            $table->index(['owner_id', 'status'], 'cpc_owner_status_idx');
        });

        Schema::table('reservation_relocations', function (Blueprint $table): void {
            $table->string('fault_attribution', 32)->nullable()->after('status');
            $table->index(['source_reservation_id', 'status'], 'reloc_source_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('reservation_relocations', function (Blueprint $table): void {
            $table->dropIndex('reloc_source_status_idx');
            $table->dropColumn('fault_attribution');
        });

        Schema::table('customer_protection_cases', function (Blueprint $table): void {
            $table->dropIndex('cpc_owner_status_idx');
            $table->dropIndex('cpc_prop_status_attr_idx');
            $table->dropConstrainedForeignId('fault_verified_by_admin_id');
            $table->dropColumn(['fault_attribution', 'fault_verified_at']);
        });
    }
};
