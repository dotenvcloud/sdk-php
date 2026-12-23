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

final class ClientResponseShapeTest extends TestCase
{
    private function client(Response ...$responses): Client
    {
        $http = new HttpClient(['handler' => HandlerStack::create(new MockHandler(array_values($responses))), 'http_errors' => false]);

        return new Client('k', 'o', 'https://api.example.test', $http);
    }

    public function test_error_body_with_unexpected_types_falls_back_to_defaults(): void
    {
        try {
            $this->client(new Response(422, [], '{"error":["x"],"message":{"a":1},"details":"nope"}'))->request('GET', 'x');
            $this->fail('expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame('api_error', $e->errorCode);
            $this->assertSame('API request failed', $e->getMessage());
            $this->assertSame([], $e->details);
        }
    }

    public function test_history_keeps_only_object_entries(): void
    {
        $client = $this->client(new Response(200, [], '{"data":[{"version":"1"},"junk",2]}'));

        $this->assertSame([['version' => '1']], $client->encryptionKeys->history('p'));
    }

    public function test_purge_count_defaults_to_zero_for_unexpected_data(): void
    {
        $client = $this->client(new Response(200, [], '{"data":"nope"}'));

        $this->assertSame(0, $client->secretVersions->purgeHistory('p'));
    }
}
