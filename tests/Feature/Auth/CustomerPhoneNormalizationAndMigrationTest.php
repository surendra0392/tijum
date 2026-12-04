<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\CustomerPhone;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class CustomerPhoneNormalizationAndMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_phone_normalizes_indian_and_formatted_numbers_and_rejects_non_phone_inputs(): void
    {
        $this->assertSame('9876543210', CustomerPhone::normalize('9876543210'));
        $this->assertSame('9876543210', CustomerPhone::normalize('+91 9876543210'));
        $this->assertSame('9876543210', CustomerPhone::normalize('+91 (987) 654-3210'));
        $this->assertSame('123456789012', CustomerPhone::normalize('123456789012'));

        $this->assertSame('9876543210', CustomerPhone::loginNumber('9876543210'));
        $this->assertSame('9876543210', CustomerPhone::loginNumber('+919876543210'));
        $this->assertSame('9876543210', CustomerPhone::loginNumber('+91 (987) 654-3210'));

        $this->assertNull(CustomerPhone::loginNumber('guest@example.com'));
        $this->assertNull(CustomerPhone::loginNumber('abc9876543210'));
        $this->assertNull(CustomerPhone::loginNumber(''));
        $this->assertNull(CustomerPhone::loginNumber('   '));
        $this->assertNull(CustomerPhone::loginNumber('---'));
        $this->assertNull(CustomerPhone::loginNumber('+() '));
    }

    public function test_migration_normalizes_valid_phones_clears_invalid_phones_and_enforces_uniqueness(): void
    {
        $migration = require database_path('migrations/2026_12_03_175128_normalize_and_enforce_unique_customer_phone.php');

        $migration->down();

        try {
            $formatted = User::factory()->create([
                'phone' => '+91 (987) 654-3210',
                'phone_verified_at' => now(),
            ]);
            $invalidText = User::factory()->create([
                'phone' => 'not-a-phone',
                'phone_verified_at' => now(),
            ]);
            $blankPunctuation = User::factory()->create([
                'phone' => '---',
                'phone_verified_at' => now(),
            ]);
            $nullOne = User::factory()->create(['phone' => null]);
            $nullTwo = User::factory()->create(['phone' => null]);

            $migration->up();

            $formatted->refresh();
            $invalidText->refresh();
            $blankPunctuation->refresh();

            $this->assertSame('9876543210', $formatted->phone);
            $this->assertNotNull($formatted->phone_verified_at);

            $this->assertNull($invalidText->phone);
            $this->assertNull($invalidText->phone_verified_at);

            $this->assertNull($blankPunctuation->phone);
            $this->assertNull($blankPunctuation->phone_verified_at);

            $this->assertNull($nullOne->fresh()?->phone);
            $this->assertNull($nullTwo->fresh()?->phone);

            $this->expectException(QueryException::class);
            User::factory()->create(['phone' => '9876543210']);
        } finally {
            DB::table('users')->delete();
        }
    }

    public function test_migration_aborts_and_rolls_back_without_data_loss_when_canonical_phones_collide(): void
    {
        $migration = require database_path('migrations/2026_12_03_175128_normalize_and_enforce_unique_customer_phone.php');

        $migration->down();

        $first = User::factory()->create([
            'phone' => '+91 9876543210',
            'phone_verified_at' => now(),
        ]);
        $second = User::factory()->create([
            'phone' => '9876543210',
            'phone_verified_at' => now(),
        ]);

        try {
            $caught = null;

            try {
                $migration->up();
            } catch (RuntimeException $exception) {
                $caught = $exception;
            }

            $this->assertInstanceOf(RuntimeException::class, $caught);
            $this->assertStringContainsString((string) $first->id, $caught->getMessage());
            $this->assertStringContainsString((string) $second->id, $caught->getMessage());

            $this->assertSame('+91 9876543210', $first->fresh()?->phone);
            $this->assertSame('9876543210', $second->fresh()?->phone);
            $this->assertDatabaseCount('users', 2);
        } finally {
            DB::table('users')->where('id', $second->id)->delete();
            $migration->up();
        }
    }
}
