<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use PHPUnit\Framework\TestCase;

final class StoreSecretsTest extends TestCase
{
    use FakesApi;

    public function test_store_returns_the_stored_level(): void
    {
        $body = ['data' => ['type' => 'secrets', 'level' => 'environment', 'source' => 'production', 'bytes' => 42], 'message' => 'Secrets stored successfully.'];
        $client = $this->fakeClient([self::json($body)]);

        $result = $client->secrets->store('app', 'CT', 'web', 'production');

        $this->assertSame(['POST /api/v1/o/secrets/store'], $this->sentRequests());
        $this->assertSame('environment', $result['data']['level']);
        $this->assertSame(42, $result['data']['bytes']);
        $this->assertSame($body, $result);
    }
}
