<?php

namespace App\Services;

class FingerprintService
{
    public function normalizeMessage(string $message): string
    {
        $normalized = trim($message);
        $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace('/\b\d+\b/', '{n}', $normalized) ?? $normalized;

        return $normalized;
    }

    public function generate(
        int $projectId,
        string $environment,
        string $type,
        ?string $exceptionClass,
        ?string $file,
        ?int $line,
        string $message,
    ): string {
        $payload = implode('|', [
            (string) $projectId,
            $environment,
            $type,
            $exceptionClass ?? '',
            $file ?? '',
            (string) ($line ?? ''),
            $this->normalizeMessage($message),
        ]);

        return hash('sha256', $payload);
    }
}
