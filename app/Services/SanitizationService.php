<?php

namespace App\Services;

class SanitizationService
{
    /** @var array<int, string> */
    private const SENSITIVE_KEYS = [
        'password',
        'passwd',
        'pwd',
        'token',
        'access_token',
        'refresh_token',
        'api_key',
        'apikey',
        'secret',
        'client_secret',
        'authorization',
        'cookie',
        'set-cookie',
        'bearer',
        'private_key',
    ];

    public function sanitize(mixed $data): mixed
    {
        if (is_array($data)) {
            $sanitized = [];

            foreach ($data as $key => $value) {
                if ($this->isSensitiveKey((string) $key)) {
                    $sanitized[$key] = '[REDACTED]';

                    continue;
                }

                $sanitized[$key] = $this->sanitize($value);
            }

            return $sanitized;
        }

        if (is_string($data)) {
            return $this->sanitizeString($data);
        }

        return $data;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(str_replace(['-', ' '], '_', $key));

        foreach (self::SENSITIVE_KEYS as $sensitiveKey) {
            if ($normalized === $sensitiveKey || str_contains($normalized, $sensitiveKey)) {
                return true;
            }
        }

        return false;
    }

    private function sanitizeString(string $value): string
    {
        if (preg_match('/^Bearer\s+.+/i', $value)) {
            return '[REDACTED]';
        }

        return $value;
    }
}
