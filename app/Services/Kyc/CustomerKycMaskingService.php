<?php

declare(strict_types=1);

namespace App\Services\Kyc;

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

    public function maskIdentifier(?string $identifier): ?string
    {
        if (! is_string($identifier)) {
            return null;
        }

        $clean = preg_replace('/[^A-Za-z0-9]/', '', trim($identifier));
        if (! is_string($clean) || $clean === '') {
            return null;
        }

        $len = strlen($clean);
        if ($len <= 4) {
            return str_repeat('X', max(0, 4 - $len)).$clean;
        }

        $suffix = substr($clean, -4);

        return 'XXXX-'.$suffix;
    }

    public function hashIdentifier(?string $identifier): ?string
    {
        if (! is_string($identifier)) {
            return null;
        }

        $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', trim($identifier)));
        if ($clean === '') {
            return null;
        }

        $key = (string) config('app.key', 'tijum-kyc-default-key');

        return hash_hmac('sha256', $clean, $key);
    }

    public function hashCallbackState(string $stateToken): string
    {
        $key = (string) config('app.key', 'tijum-kyc-default-key');

        return hash_hmac('sha256', $stateToken, $key);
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
