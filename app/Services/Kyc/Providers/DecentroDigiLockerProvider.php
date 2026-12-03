<?php

declare(strict_types=1);

namespace App\Services\Kyc\Providers;

use App\Enums\CustomerKycDocumentType;
use App\Enums\CustomerKycMethod;
use App\Enums\CustomerKycStatus;
use App\Models\CustomerVerificationAttempt;
use App\Services\Kyc\Contracts\IdentityVerificationProvider;
use App\Services\Kyc\CustomerKycMaskingService;
use App\Services\Kyc\DTO\VerificationOutcomeResult;
use App\Services\Kyc\DTO\VerificationSessionRequest;
use App\Services\Kyc\DTO\VerificationSessionResult;
use App\Services\Kyc\DTO\VerifiedWebhookPayload;
use App\Services\Kyc\Exceptions\InvalidCallbackStateException;
use App\Services\Kyc\Exceptions\InvalidProviderConfigurationException;
use App\Services\Kyc\Exceptions\InvalidWebhookSignatureException;
use App\Services\Kyc\Exceptions\ProviderUnavailableException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DecentroDigiLockerProvider implements IdentityVerificationProvider
{
    public function __construct(
        private readonly CustomerKycMaskingService $masking,
    ) {}

    public function identifier(): string
    {
        return 'decentro_digilocker';
    }

    public function displayName(): string
    {
        return 'DigiLocker (Decentro UIStream)';
    }

    public function isAvailable(): bool
    {
        $cfg = $this->config();
        $baseUrl = trim((string) ($cfg['base_url'] ?? ''));

        if ($baseUrl === '' || filter_var($baseUrl, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        return trim((string) ($cfg['client_id'] ?? '')) !== ''
            && trim((string) ($cfg['client_secret'] ?? '')) !== ''
            && trim((string) ($cfg['module_secret'] ?? '')) !== ''
            && trim((string) ($cfg['webhook_secret'] ?? '')) !== '';
    }

    public function isTestOnly(): bool
    {
        return false;
    }

    public function supportedMethods(): array
    {
        return $this->isAvailable() ? [CustomerKycMethod::DigiLocker] : [];
    }

    public function supportedDocuments(CustomerKycMethod $method): array
    {
        if (! $this->isAvailable() || $method !== CustomerKycMethod::DigiLocker) {
            return [];
        }

        $configured = $this->config()['supported_documents'] ?? [];
        if (! is_array($configured)) {
            return [];
        }

        $docs = [];
        foreach ($configured as $raw) {
            $doc = CustomerKycDocumentType::tryFrom((string) $raw);
            if ($doc !== null) {
                $docs[] = $doc;
            }
        }

        return $docs;
    }

    public function createVerificationSession(VerificationSessionRequest $request): VerificationSessionResult
    {
        $this->assertConfigured();

        $cfg = $this->config();
        $baseUrl = rtrim((string) $cfg['base_url'], '/');
        $timeout = max(5, (int) ($cfg['timeout_seconds'] ?? 15));
        $redirectWithState = $request->callbackUrl
            .(str_contains($request->callbackUrl, '?') ? '&' : '?')
            .'state='.urlencode($request->callbackStateToken);

        try {
            $response = Http::timeout($timeout)
                ->retry(2, 200, throw: false)
                ->withHeaders([
                    'client_id' => (string) $cfg['client_id'],
                    'client_secret' => (string) $cfg['client_secret'],
                    'module_secret' => (string) $cfg['module_secret'],
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->post("{$baseUrl}/v2/kyc/workflows/uistream", [
                    'reference_id' => $request->attemptReference,
                    'consent' => true,
                    'purpose' => mb_substr($request->purpose, 0, 120),
                    'uistream' => 'DIGILOCKER',
                    'redirect_url' => $redirectWithState,
                    'callback_url' => route('kyc.webhook', ['provider' => $this->identifier()]),
                    'additional_data' => array_filter([
                        'name' => $request->customerName,
                        'mobile' => $request->customerPhone,
                        'document_type' => $request->documentType->value,
                    ]),
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Decentro DigiLocker session connection failure.', [
                'attempt_reference' => $request->attemptReference,
                'error' => $this->masking->redactText($e->getMessage()),
            ]);

            throw new ProviderUnavailableException('Identity verification provider is temporarily unreachable. Please try again later.');
        }

        if ($response->serverError() || $response->status() === 429) {
            throw new ProviderUnavailableException('Identity verification provider is temporarily unavailable. Please try again later.');
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];

        if (! $response->successful()) {
            $errorCode = is_string($body['responseCode'] ?? null) ? $body['responseCode'] : 'PROVIDER_REJECTED';

            Log::warning('Decentro DigiLocker rejected session request.', [
                'attempt_reference' => $request->attemptReference,
                'http_status' => $response->status(),
                'error_code' => $errorCode,
            ]);

            throw new ProviderUnavailableException('Unable to start digital verification session with provider right now.');
        }

        $data = is_array($body['data'] ?? null) ? $body['data'] : [];
        $sessionId = (string) ($body['decentroTxnId'] ?? $data['decentroTxnId'] ?? $request->attemptReference);
        $hostedUrl = $data['url'] ?? $data['link'] ?? $body['url'] ?? null;

        if (! is_string($hostedUrl) || $hostedUrl === '' || filter_var($hostedUrl, FILTER_VALIDATE_URL) === false) {
            throw new ProviderUnavailableException('Verification provider did not return a valid hosted session URL.');
        }

        return new VerificationSessionResult(
            providerSessionId: $sessionId,
            hostedUrl: $hostedUrl,
            status: CustomerKycStatus::InProgress,
            sanitizedMetadata: $this->masking->sanitizeArray([
                'decentro_txn_id' => $sessionId,
                'response_code' => $body['responseCode'] ?? null,
            ]),
        );
    }

    public function getVerificationStatus(CustomerVerificationAttempt $attempt): VerificationOutcomeResult
    {
        $this->assertConfigured();

        return new VerificationOutcomeResult(
            status: $attempt->status->isTerminal()
                ? $attempt->status
                : CustomerKycStatus::PendingVerification,
            providerReference: $attempt->provider_session_id,
            sanitizedMetadata: [
                'source' => 'status_poll',
                'attempt_reference' => $attempt->attempt_reference,
            ],
        );
    }

    public function verifyCallback(Request $request, CustomerVerificationAttempt $attempt): VerificationOutcomeResult
    {
        $state = $request->query('state');
        if (! is_string($state) || $state === '' || $attempt->callback_state_hash === null) {
            throw new InvalidCallbackStateException('Missing or invalid verification callback state.');
        }

        $expectedHash = $attempt->callback_state_hash;
        $actualHash = $this->masking->hashCallbackState($state);

        if (! hash_equals($expectedHash, $actualHash)) {
            throw new InvalidCallbackStateException('Verification callback state failed integrity verification.');
        }

        // Never trust redirect query parameters (e.g. ?status=success) as evidence of verification.
        return $this->getVerificationStatus($attempt);
    }

    public function verifyWebhook(Request $request): VerifiedWebhookPayload
    {
        $this->assertConfigured();

        $cfg = $this->config();
        $secret = (string) ($cfg['webhook_secret'] ?? '');
        $headerName = (string) ($cfg['webhook_signature_header'] ?? 'X-Decentro-Signature');
        $rawBody = $request->getContent();
        $providedSig = (string) $request->header($headerName, '');

        if ($secret === '' || $providedSig === '') {
            throw new InvalidWebhookSignatureException('Missing webhook signature credentials or header.');
        }

        $expectedSig = hash_hmac('sha256', $rawBody, $secret);
        if (! hash_equals($expectedSig, $providedSig)) {
            throw new InvalidWebhookSignatureException('Webhook signature verification failed.');
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            throw new InvalidWebhookSignatureException('Malformed webhook JSON payload.');
        }

        $providerStatus = strtoupper((string) ($payload['status'] ?? 'PENDING'));
        $normalizedStatus = match ($providerStatus) {
            'SUCCESS', 'VERIFIED', 'COMPLETED' => CustomerKycStatus::Verified,
            'FAILURE', 'FAILED', 'ERROR' => CustomerKycStatus::Failed,
            'EXPIRED' => CustomerKycStatus::Expired,
            'CANCELLED', 'CANCELED' => CustomerKycStatus::Cancelled,
            default => CustomerKycStatus::PendingVerification,
        };

        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $eventId = (string) ($payload['eventId'] ?? $payload['decentroTxnId'] ?? hash('sha256', $rawBody));
        $sessionId = is_string($payload['decentroTxnId'] ?? null) ? $payload['decentroTxnId'] : null;
        $attemptRef = is_string($payload['referenceId'] ?? null)
            ? $payload['referenceId']
            : (is_string($payload['reference_id'] ?? null) ? $payload['reference_id'] : null);
        $docType = CustomerKycDocumentType::tryFrom((string) ($data['document_type'] ?? ''));

        $verifiedName = match (true) {
            is_string($data['verified_name'] ?? null) && trim($data['verified_name']) !== '' => $data['verified_name'],
            is_string($data['name'] ?? null) && trim($data['name']) !== '' => $data['name'],
            default => null,
        };

        $rawOrPartialId = null;
        foreach (['masked_identifier', 'masked_aadhaar', 'aadhaar', 'uid', 'document_number'] as $idField) {
            $candidate = $data[$idField] ?? null;
            if (is_string($candidate) && trim($candidate) !== '') {
                $rawOrPartialId = $candidate;
                break;
            }
        }

        $now = CarbonImmutable::now();
        $validityDays = max(30, (int) config('tijum.customer_kyc.verification_validity_days', 365));

        $outcome = new VerificationOutcomeResult(
            status: $normalizedStatus,
            providerReference: $sessionId,
            documentType: $docType,
            verifiedName: $verifiedName,
            rawOrPartialIdentifier: $rawOrPartialId,
            issuerName: 'DigiLocker Issuer Verified',
            evidenceReference: $sessionId ?? $eventId,
            verifiedAt: $normalizedStatus === CustomerKycStatus::Verified ? $now : null,
            expiresAt: $normalizedStatus === CustomerKycStatus::Verified ? $now->addDays($validityDays) : null,
            sanitizedErrorCode: $normalizedStatus === CustomerKycStatus::Failed ? (string) ($payload['responseCode'] ?? 'PROVIDER_FAILED') : null,
            sanitizedErrorMessage: $normalizedStatus === CustomerKycStatus::Failed ? 'Identity verification could not be completed with the issuer.' : null,
            sanitizedMetadata: $this->masking->sanitizeArray($data),
        );

        return new VerifiedWebhookPayload(
            provider: $this->identifier(),
            providerEventId: $eventId,
            eventType: strtolower((string) ($payload['event'] ?? $providerStatus)),
            attemptReference: $attemptRef,
            providerSessionId: $sessionId,
            outcome: $outcome,
            eventTimestamp: $now,
            sanitizedMetadata: $this->masking->sanitizeArray($payload),
        );
    }

    public function cancelVerificationSession(CustomerVerificationAttempt $attempt): void
    {
        // Local session cancellation ensures future callbacks/webhooks do not apply cleanly.
    }

    /**
     * @return array<string, mixed>
     */
    private function config(): array
    {
        $cfg = config('tijum.customer_kyc.providers.decentro', []);

        return is_array($cfg) ? $cfg : [];
    }

    private function assertConfigured(): void
    {
        if (! $this->isAvailable()) {
            throw new InvalidProviderConfigurationException('Decentro DigiLocker provider is missing required configuration credentials.');
        }
    }
}
