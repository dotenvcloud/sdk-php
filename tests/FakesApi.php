<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Client;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

trait FakesApi
{
    /** @var list<RequestInterface> */
    private array $sent = [];

    /**
     * @param  list<Response>  $responses
     */
    private function fakeClient(array $responses, string $organization = 'o', int $maxRetries = 3): Client
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(function (callable $handler): callable {
            return function (RequestInterface $request, array $options) use ($handler): mixed {
                $this->sent[] = $request;

                return $handler($request, $options);
            };
        });
        $http = new HttpClient(['base_uri' => 'https://api.example.test/', 'handler' => $stack, 'http_errors' => false]);

        return new Client('k', $organization, 'https://api.example.test', $http, maxRetries: $maxRetries);
    }

    /**
     * @param  array<mixed>|null  $body
     */
    private static function json(?array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], $body === null ? '' : (string) json_encode($body));
    }

    /**
     * @return list<string>
     */
    private function sentRequests(): array
    {
        return array_map(function (RequestInterface $r): string {
            $query = $r->getUri()->getQuery();

            return $r->getMethod().' '.$r->getUri()->getPath().($query !== '' ? "?{$query}" : '');
        }, $this->sent);
    }

    private function sentBody(int $index = 0): mixed
    {
        $body = (string) $this->sent[$index]->getBody();

        return $body === '' ? null : json_decode($body, true);
    }
}
