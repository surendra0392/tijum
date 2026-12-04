<?php

declare(strict_types=1);

use App\Support\CustomerPhone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $ownersByPhone = [];
            $updates = [];

            foreach (DB::table('users')->whereNotNull('phone')->select('id', 'phone')->lazyById() as $user) {
                $canonical = CustomerPhone::loginNumber($user->phone) ?: null;
                if ($canonical !== null && isset($ownersByPhone[$canonical])) {
                    throw new RuntimeException("Resolve the duplicate customer phone for user IDs {$ownersByPhone[$canonical]} and {$user->id} before migrating.");
                }
                if ($canonical !== null) {
                    $ownersByPhone[$canonical] = $user->id;
                }
                if ($canonical !== $user->phone) {
                    $updates[$user->id] = $canonical;
                }
            }

            foreach ($updates as $id => $phone) {
                $attributes = $phone === null ? ['phone' => null, 'phone_verified_at' => null] : ['phone' => $phone];
                DB::table('users')->where('id', $id)->update($attributes);
            }
        });

        Schema::table('users', fn (Blueprint $table) => $table->unique('phone'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropUnique(['phone']));
    }
};
