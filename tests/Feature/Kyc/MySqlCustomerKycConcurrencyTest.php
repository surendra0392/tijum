<?php

declare(strict_types=1);

namespace Tests\Feature\Kyc;

use App\Enums\CustomerKycDocumentType;
use App\Enums\CustomerKycMethod;
use App\Enums\CustomerKycStatus;
use App\Models\CustomerIdentityVerification;
use App\Models\CustomerKycWebhookEvent;
use App\Models\CustomerVerificationAttempt;
use App\Services\Kyc\CustomerKycOrchestrator;
use App\Services\Kyc\Providers\SandboxTestIdentityVerificationProvider;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\ReservationTestHelpers;
use Tests\TestCase;

class MySqlCustomerKycConcurrencyTest extends TestCase
{
    use ReservationTestHelpers;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::getDriverName() !== 'mysql'
            || ! str_ends_with((string) DB::getDatabaseName(), '_test')) {
            $this->markTestSkipped('Requires an isolated MySQL database ending in _test.');
        }

        config([
            'tijum.customer_kyc.enabled' => true,
            'tijum.customer_kyc.required_for_booking' => true,
            'tijum.customer_kyc.provider' => 'sandbox',
            'tijum.customer_kyc.test_mode' => true,
        ]);
    }

    public function test_mysql_session_initiation_idempotency_and_single_active_attempt_invariant(): void
    {
        $user = $this->createCustomerUser();
        $orchestrator = app(CustomerKycOrchestrator::class);
        $idempotencyKey = (string) Str::uuid();

        $first = $orchestrator->initiateSession($user, [
            'verification_method' => CustomerKycMethod::DigiLocker->value,
            'document_type' => CustomerKycDocumentType::Aadhaar->value,
            'consent_accepted' => true,
            'idempotency_key' => $idempotencyKey,
        ]);

        $second = $orchestrator->initiateSession($user, [
            'verification_method' => CustomerKycMethod::DigiLocker->value,
            'document_type' => CustomerKycDocumentType::Aadhaar->value,
            'consent_accepted' => true,
            'idempotency_key' => $idempotencyKey,
        ]);

        $this->assertFalse($first['replayed']);
        $this->assertTrue($second['replayed']);
        $this->assertSame($first['attempt']->id, $second['attempt']->id);
        $this->assertSame(1, CustomerIdentityVerification::query()->where('user_id', $user->id)->count());
        $this->assertSame(1, CustomerVerificationAttempt::query()->where('user_id', $user->id)->count());
    }

    public function test_mysql_duplicate_webhook_event_is_deduplicated_by_unique_constraint(): void
    {
        $user = $this->createCustomerUser();
        $orchestrator = app(CustomerKycOrchestrator::class);
        $sandbox = app(SandboxTestIdentityVerificationProvider::class);

        $session = $orchestrator->initiateSession($user, [
            'verification_method' => CustomerKycMethod::DigiLocker->value,
            'document_type' => CustomerKycDocumentType::Aadhaar->value,
            'consent_accepted' => true,
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $payload = json_encode([
            'event_id' => 'EVT-MYSQL-DUP-001',
            'event_type' => 'verification.completed',
            'attempt_reference' => $session['attempt']->attempt_reference,
            'status' => CustomerKycStatus::Verified->value,
            'document_type' => CustomerKycDocumentType::Aadhaar->value,
            'verified_name' => $user->name,
            'identifier' => 'XXXX1234',
            'event_timestamp' => CarbonImmutable::now()->toIso8601String(),
        ], JSON_THROW_ON_ERROR);

        $signature = $sandbox->signWebhookBody($payload);

        $req1 = Request::create('/webhooks/identity-verification/sandbox', 'POST', [], [], [], [
            'HTTP_X_SANDBOX_KYC_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
        $res1 = $orchestrator->handleWebhook('sandbox', $req1);

        $req2 = Request::create('/webhooks/identity-verification/sandbox', 'POST', [], [], [], [
            'HTTP_X_SANDBOX_KYC_SIGNATURE' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ], $payload);
        $res2 = $orchestrator->handleWebhook('sandbox', $req2);

        $this->assertSame('processed', $res1['status']);
        $this->assertFalse($res1['duplicate']);
        $this->assertSame('duplicate', $res2['status']);
        $this->assertTrue($res2['duplicate']);
        $this->assertSame(
            1,
            CustomerKycWebhookEvent::query()
                ->where('provider', 'sandbox')
                ->where('provider_event_id', 'EVT-MYSQL-DUP-001')
                ->count(),
        );
    }
}
