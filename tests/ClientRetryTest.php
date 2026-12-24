<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Client;
use DotEnv\SDK\Exceptions\ApiException;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Throwable;

final class ClientRetryTest extends TestCase
{
    private MockHandler $mock;

    private function client(Response|Throwable ...$replies): Client
    {
        $this->mock = new MockHandler(array_values($replies));
        $http = new HttpClient(['handler' => HandlerStack::create($this->mock), 'http_errors' => false]);

        return new Client('k', 'o', 'https://api.example.test', $http);
    }

    private static function unavailable(int $status): Response
    {
        return new Response($status, ['Retry-After' => '0']);
    }

    private static function networkError(): ConnectException
    {
        return new ConnectException('connection refused', new Request('GET', 'x'));
    }

    public function test_get_is_retried_after_a_503(): void
    {
        $client = $this->client(self::unavailable(503), new Response(200, [], '{"ok":true}'));

        $this->assertSame(['ok' => true], $client->request('GET', 'x'));
        $this->assertSame(0, $this->mock->count());
    }

    public function test_post_is_not_retried_after_a_503(): void
    {
        $client = $this->client(self::unavailable(503), new Response(200, [], '{}'));

        try {
            $client->request('POST', 'x', []);
            $this->fail('expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame(503, $e->status);
        }
        $this->assertSame(1, $this->mock->count());
    }

    public function test_post_is_retried_after_a_429(): void
    {
        $client = $this->client(self::unavailable(429), new Response(200, [], '{"ok":true}'));

        $this->assertSame(['ok' => true], $client->request('POST', 'x', []));
    }

    public function test_gives_up_after_three_retries(): void
    {
        $client = $this->client(self::unavailable(500), self::unavailable(502), self::unavailable(503), self::unavailable(504), new Response(200, [], '{}'));

        try {
            $client->request('GET', 'x');
            $this->fail('expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame(504, $e->status);
        }
        $this->assertSame(1, $this->mock->count());
    }

    public function test_network_error_is_retried_for_get_but_not_post(): void
    {
        $get = $this->client(self::networkError(), new Response(200, [], '{"ok":true}'));
        $this->assertSame(['ok' => true], $get->request('GET', 'x'));

        $post = $this->client(self::networkError(), new Response(200, [], '{}'));
        try {
            $post->request('POST', 'x', []);
            $this->fail('expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame(ApiException::REQUEST_FAILED, $e->errorCode);
        }
        $this->assertSame(1, $this->mock->count());
    }

    public function test_retries_can_be_turned_off(): void
    {
        $this->mock = new MockHandler([self::unavailable(503), new Response(200, [], '{}')]);
        $http = new HttpClient(['handler' => HandlerStack::create($this->mock), 'http_errors' => false]);
        $client = new Client('k', 'o', 'https://api.example.test', $http, maxRetries: 0);

        $this->expectException(ApiException::class);
        $client->request('GET', 'x');
    }
}
