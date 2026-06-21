<?php

namespace Tests\Unit;

use App\Services\SanitizationService;
use PHPUnit\Framework\TestCase;

class SanitizationServiceTest extends TestCase
{
    public function test_it_redacts_sensitive_keys_recursively(): void
    {
        $service = new SanitizationService;

        $result = $service->sanitize([
            'user' => [
                'email' => 'user@example.com',
                'password' => 'secret',
                'meta' => [
                    'access_token' => 'abc123',
                ],
            ],
            'authorization' => 'Bearer token',
        ]);

        $this->assertSame('user@example.com', $result['user']['email']);
        $this->assertSame('[REDACTED]', $result['user']['password']);
        $this->assertSame('[REDACTED]', $result['user']['meta']['access_token']);
        $this->assertSame('[REDACTED]', $result['authorization']);
    }
}
