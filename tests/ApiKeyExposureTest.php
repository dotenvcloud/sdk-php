<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Client;
use PHPUnit\Framework\TestCase;
use ReflectionParameter;
use SensitiveParameter;

final class ApiKeyExposureTest extends TestCase
{
    private const KEY = 'dk_live_secret_123';

    public function test_dumping_the_client_does_not_show_the_api_key(): void
    {
        $client = new Client(self::KEY, 'o');

        ob_start();
        var_dump($client);
        $dump = (string) ob_get_clean();

        $this->assertStringNotContainsString(self::KEY, $dump);
        $this->assertStringNotContainsString(self::KEY, print_r($client, true));
        $this->assertStringContainsString('o', $dump);
    }

    public function test_the_api_key_parameter_is_redacted_from_stack_traces(): void
    {
        $parameter = new ReflectionParameter([Client::class, '__construct'], 'apiKey');

        $this->assertNotEmpty($parameter->getAttributes(SensitiveParameter::class));
    }
}
