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
use Psr\Http\Message\RequestInterface;

final class ReadPathTest extends TestCase
{
    private MockHandler $mock;

    /** @var list<string> */
    private array $requests = [];

    private function client(string ...$bodies): Client
    {
        $this->mock = new MockHandler(array_map(fn (string $b): Response => new Response(200, [], $b), array_values($bodies)));
        $stack = HandlerStack::create($this->mock);
        $stack->push(function (callable $handler): callable {
            return function (RequestInterface $request, array $options) use ($handler): mixed {
                $this->requests[] = $request->getMethod().' '.$request->getUri()->getPath();

                return $handler($request, $options);
            };
        });
        $http = new HttpClient(['base_uri' => 'https://api.example.test/', 'handler' => $stack, 'http_errors' => false]);

        return new Client('k', 'o', 'https://api.example.test', $http);
    }

    /**
     * @param  array<string, mixed>  $key
     */
    private static function keyBody(array $key): string
    {
        return (string) json_encode(['data' => ['id' => 'k1', 'attributes' => ['content' => json_encode(['key' => $key])]]]);
    }

    public function test_secrets_get_reads_each_level_shape(): void
    {
        $body = '{"data":{"type":"secrets","attributes":{"encrypted":true,"format":"env","levels":{"project":{"encrypted":true,"content":"cipher","source":"project"}}}},"meta":{}}';
        $client = $this->client($body, $body, $body);

        $result = $client->secrets->get('app');
        $client->secrets->get('app', 'production');
        $client->secrets->get('app', 'production', 'api');

        $this->assertSame([
            'GET /api/v1/o/app/secrets',
            'GET /api/v1/o/app/production/secrets',
            'GET /api/v1/o/app/production/api/secrets',
        ], $this->requests);
        $this->assertSame(json_decode($body, true), $result);
    }

    public function test_secrets_get_keeps_each_level_secret_id(): void
    {
        $body = '{"data":{"type":"secrets","attributes":{"encrypted":true,"format":"env","levels":{"project":{"id":11,"encrypted":true,"content":"c1","source":"app"},"target":{"id":12,"encrypted":true,"content":"c2","source":"production"}}}},"meta":{}}';

        $result = $this->client($body)->secrets->get('app', 'production');

        $this->assertSame(json_decode($body, true), $result);
        $this->assertStringContainsString('"id":11', (string) json_encode($result));
    }

    public function test_encryption_key_get_returns_the_client_managed_proof_parameters(): void
    {
        $client = $this->client(self::keyBody(['managed' => 'client', 'version' => 3, 'key_check_salt' => 'c2FsdA==', 'key_check_iterations' => 600000]));

        $descriptor = $client->encryptionKeys->get('app');

        $this->assertSame(['GET /api/v1/o/app/encryption-key'], $this->requests);
        $this->assertSame([
            'id' => 'k1',
            'managed' => 'client',
            'version' => 3,
            'key_check_salt' => 'c2FsdA==',
            'key_check_iterations' => 600000,
        ], $descriptor);
    }

    public function test_encryption_key_get_returns_the_server_managed_key(): void
    {
        $client = $this->client(self::keyBody(['managed' => 'server', 'key' => 'server-key', 'version' => 1]));

        $descriptor = $client->encryptionKeys->get('app');

        $this->assertSame('server-key', $descriptor['key'] ?? null);
    }

    public function test_encryption_key_get_rejects_a_descriptor_that_is_not_json(): void
    {
        $client = $this->client('{"data":{"id":"k1","attributes":{"content":"not json"}}}');

        try {
            $client->encryptionKeys->get('app');
            $this->fail('expected ApiException');
        } catch (ApiException $e) {
            $this->assertSame(ApiException::INVALID_RESPONSE, $e->errorCode);
        }
    }
}
