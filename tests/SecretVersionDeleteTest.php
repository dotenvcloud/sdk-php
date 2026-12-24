<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Client;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class SecretVersionDeleteTest extends TestCase
{
    private MockHandler $mock;

    private function client(): Client
    {
        $this->mock = new MockHandler([new Response(204)]);
        $http = new HttpClient(['base_uri' => 'https://api.example.test/', 'handler' => HandlerStack::create($this->mock), 'http_errors' => false]);

        return new Client('k', 'o', 'https://api.example.test', $http);
    }

    private function lastRequest(): string
    {
        $request = $this->mock->getLastRequest();
        $this->assertNotNull($request);

        return $request->getMethod().' '.$request->getUri()->getPath().($request->getUri()->getQuery() !== '' ? '?'.$request->getUri()->getQuery() : '');
    }

    public function test_delete_sends_no_force_by_default(): void
    {
        $this->client()->secretVersions->delete(7);

        $this->assertSame('DELETE /api/v1/o/secrets/versions/7', $this->lastRequest());
    }

    public function test_delete_can_force_a_protected_version(): void
    {
        $this->client()->secretVersions->delete(7, force: true);

        $this->assertSame('DELETE /api/v1/o/secrets/versions/7?force=1', $this->lastRequest());
    }
}
