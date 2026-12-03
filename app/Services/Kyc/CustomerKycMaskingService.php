<?php

declare(strict_types=1);

namespace App\Services\Kyc;

use App\Enums\CustomerKycDocumentType;
use App\Services\Kyc\Exceptions\InvalidProviderConfigurationException;
use Illuminate\Support\Str;

class CustomerKycMaskingService
{
    /**
     * Sensitive keys that must never persist in logs, metadata, or error summaries.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'aadhaar',
        'aadhaar_number',
        'uid',
        'vid',
        'otp',
        'otp_code',
        'biometric',
        'xml',
        'raw_xml',
        'raw_payload',
        'client_secret',
        'module_secret',
        'webhook_secret',
        'authorization',
        'token',
        'access_token',
        'password',
        'dob',
        'date_of_birth',
        'address',
        'full_address',
        'document_number',
        'id_number',
        'photo',
        'image',
    ];

    public function resolveHmacKey(): string
    {
        $dedicated = trim((string) config('tijum.customer_kyc.hmac_key', ''));
        if ($dedicated !== '') {
            return $dedicated;
        }

        if (app()->isProduction() && (bool) config('tijum.customer_kyc.enabled', false)) {
            throw new InvalidProviderConfigurationException('CUSTOMER_KYC_HMAC_KEY must be configured independently of APP_KEY in production.');
        }

        // Non-production domain-separated fallback so HMAC and encryption keys never collide.
        return hash('sha256', 'tijum-kyc-hmac-dev:'.(string) config('app.key', 'tijum-kyc-default-key'));
    }

    public function maskIdentifier(?string $identifier, ?CustomerKycDocumentType $documentType = null): ?string
    {
        if (! is_string($identifier)) {
            return null;
        }

        $clean = preg_replace('/[^A-Za-z0-9]/', '', trim($identifier));
        if (! is_string($clean) || $clean === '') {
            return null;
        }

        $suffix = strlen($clean) <= 4
            ? str_repeat('X', max(0, 4 - strlen($clean))).$clean
            : substr($clean, -4);

        if ($documentType === CustomerKycDocumentType::Aadhaar) {
            return 'XXXX-XXXX-'.$suffix;
        }

        return 'XXXX-'.$suffix;
    }

    /**
     * Never hash raw 12-digit Aadhaar numbers directly: Aadhaar correlation hashes use
     * only the last 4 digits plus non-UID issuer evidence reference via a dedicated HMAC key.
     */
    public function hashIdentifier(
        ?string $identifier,
        ?CustomerKycDocumentType $documentType = null,
        ?string $evidenceReference = null,
    ): ?string {
        if (! is_string($identifier)) {
            return null;
        }

        $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', trim($identifier)));
        if ($clean === '') {
            return null;
        }

        $key = $this->resolveHmacKey();

        if ($documentType === CustomerKycDocumentType::Aadhaar) {
            $last4 = substr($clean, -4);
            $evidence = strtolower(trim((string) ($evidenceReference ?? '')));
            if ($evidence === '') {
                return null;
            }

            return hash_hmac('sha256', "aadhaar:{$last4}:{$evidence}", $key);
        }

        $prefix = $documentType instanceof CustomerKycDocumentType ? $documentType->value : 'document';

        return hash_hmac('sha256', "{$prefix}:{$clean}", $key);
    }

    public function hashCallbackState(string $stateToken): string
    {
        return hash_hmac('sha256', $stateToken, $this->resolveHmacKey());
    }

    public function matchesCallbackStateHash(string $stateToken, string $storedHash): bool
    {
        if (hash_equals($storedHash, $this->hashCallbackState($stateToken))) {
            return true;
        }

        $previousKeys = config('tijum.customer_kyc.hmac_previous_keys', []);
        if (! is_array($previousKeys)) {
            return false;
        }

        foreach ($previousKeys as $prevKey) {
            if (! is_string($prevKey) || trim($prevKey) === '') {
                continue;
            }
            if (hash_equals($storedHash, hash_hmac('sha256', $stateToken, trim($prevKey)))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function sanitizeArray(array $data): array
    {
        $clean = [];

        foreach ($data as $key => $value) {
            $normalizedKey = Str::lower((string) $key);

            if ($this->isSensitiveKey($normalizedKey)) {
                $clean[(string) $key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                /** @var array<string, mixed> $nested */
                $nested = $value;
                $clean[(string) $key] = $this->sanitizeArray($nested);

                continue;
            }

            if (is_string($value)) {
                $clean[(string) $key] = $this->redactText($value);

                continue;
            }

            $clean[(string) $key] = $value;
        }

        return $clean;
    }

    public function redactText(?string $text): ?string
    {
        if (! is_string($text) || $text === '') {
            return $text;
        }

        // Redact 12-digit Aadhaar-like numbers with optional spaces/hyphens
        $redacted = (string) preg_replace('/\b\d{4}[\s\-]?\d{4}[\s\-]?\d{4}\b/', 'XXXX-XXXX-XXXX', $text);

        return mb_substr(trim($redacted), 0, 255);
    }

    private function isSensitiveKey(string $normalizedKey): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($normalizedKey === $sensitive || str_contains($normalizedKey, $sensitive)) {
                return true;
            }
        }

        return false;
    }
}
