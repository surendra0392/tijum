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
        DB::transaction(function (): void {
            $repeatedBindings = DB::table('mobile_devices')
                ->select('device_installation_id', 'notifiable_type', 'notifiable_id')
                ->groupBy('device_installation_id', 'notifiable_type', 'notifiable_id')
                ->havingRaw('COUNT(*) > 1')->get();

            foreach ($repeatedBindings as $binding) {
                $matches = DB::table('mobile_devices')->where((array) $binding);
                $keeper = (clone $matches)->orderByDesc('is_active')
                    ->orderByRaw('COALESCE(last_used_at, registered_at) DESC')->orderByDesc('id')->value('id');
                $matches->where('id', '!=', $keeper)->delete();
            }

            foreach (['device_installation_id', 'push_token_hash'] as $key) {
                $repeatedKeys = DB::table('mobile_devices')->where('is_active', true)->whereNotNull($key)
                    ->groupBy($key)->havingRaw('COUNT(*) > 1')->pluck($key);

                foreach ($repeatedKeys as $value) {
                    $matches = DB::table('mobile_devices')->where('is_active', true)->where($key, $value);
                    $keeper = (clone $matches)->orderByRaw('COALESCE(last_used_at, registered_at) DESC')->orderByDesc('id')->value('id');
                    $matches->where('id', '!=', $keeper)->update(['is_active' => false, 'revoked_at' => now()]);
                }
            }
        });

        Schema::table('mobile_devices', function (Blueprint $table): void {
            $table->string('active_installation_key')->nullable()
                ->virtualAs('CASE WHEN is_active = 1 THEN device_installation_id END');
            $table->string('active_push_token_hash', 64)->nullable()
                ->virtualAs('CASE WHEN is_active = 1 THEN push_token_hash END');
            $table->unique('active_installation_key', 'mobile_devices_active_installation_unique');
            $table->unique('active_push_token_hash', 'mobile_devices_active_push_token_unique');
        });
    }

    public function down(): void
    {
        Schema::table('mobile_devices', function (Blueprint $table): void {
            $table->dropUnique('mobile_devices_active_installation_unique');
            $table->dropUnique('mobile_devices_active_push_token_unique');
            $table->dropColumn(['active_installation_key', 'active_push_token_hash']);
        });
    }
};
