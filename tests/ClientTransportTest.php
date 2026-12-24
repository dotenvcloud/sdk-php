<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Client;
use DotEnv\SDK\Exceptions\ApiException;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class ClientTransportTest extends TestCase
{
    private function http(Client $client): HttpClient
    {
        $http = (new ReflectionProperty(Client::class, 'http'))->getValue($client);
        $this->assertInstanceOf(HttpClient::class, $http);

        return $http;
    }

    private function client(Response $response): Client
    {
        $http = new HttpClient(['handler' => HandlerStack::create(new MockHandler([$response])), 'http_errors' => false]);

        return new Client('k', 'o', 'https://api.example.test', $http);
    }

    public function test_default_client_times_out_after_thirty_seconds(): void
    {
        $this->assertSame(30.0, $this->http(new Client('k', 'o'))->getConfig('timeout'));
    }

    public function test_timeout_is_configurable(): void
    {
        $this->assertSame(5.0, $this->http(new Client('k', 'o', timeout: 5.0))->getConfig('timeout'));
    }

    public function test_successful_response_that_is_not_json_is_rejected(): void
    {
        try {
            $this->client(new Response(200, [], '<html>gateway</html>'))->request('GET', 'x');
            $this->fail('expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame(ApiException::INVALID_RESPONSE, $e->errorCode);
            $this->assertSame(200, $e->status);
        }
    }

    public function test_successful_response_with_a_json_scalar_is_rejected(): void
    {
        $this->expectException(ApiException::class);

        $this->client(new Response(200, [], '"ok"'))->request('GET', 'x');
    }

    public function test_empty_success_body_returns_an_empty_array(): void
    {
        $this->assertSame([], $this->client(new Response(204))->request('DELETE', 'x'));
    }
}
