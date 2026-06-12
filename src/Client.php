<?php

declare(strict_types=1);

namespace DotEnv\SDK;

use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Resources\EncryptionKeys;
use DotEnv\SDK\Resources\Secrets;
use DotEnv\SDK\Resources\SecretVersions;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;

/**
 * DotEnv API client. Mirrors the contract spoken by the Go SDK and CLI.
 */
final class Client
{
    public readonly Secrets $secrets;

    public readonly SecretVersions $secretVersions;

    public readonly EncryptionKeys $encryptionKeys;

    private readonly HttpClient $http;

    public function __construct(
        private readonly string $apiKey,
        public readonly string $organization,
        string $baseUrl = 'https://api.dotenv.cloud',
        ?HttpClient $http = null,
    ) {
        $this->http = $http ?? new HttpClient([
            'base_uri' => rtrim($baseUrl, '/').'/',
            'http_errors' => false,
        ]);

        $this->secrets = new Secrets($this);
        $this->secretVersions = new SecretVersions($this);
        $this->encryptionKeys = new EncryptionKeys($this);
    }

    /**
     * Perform a JSON request and return the decoded body.
     *
     * @param  array<string, mixed>|null  $body
     * @return array<string, mixed>
     */
    public function request(string $method, string $uri, ?array $body = null): array
    {
        $options = [
            'headers' => [
                'Authorization' => 'Bearer '.$this->apiKey,
                'Accept' => 'application/json',
                'X-API-Version' => '1',
            ],
        ];
        if ($body !== null) {
            $options['json'] = $body;
        }

        try {
            $response = $this->http->request($method, ltrim($uri, '/'), $options);
        } catch (GuzzleException $e) {
            // With http_errors disabled, anything thrown here is a transport
            // failure (ConnectException etc., which does NOT extend
            // RequestException) — wrap it so callers catch ApiException uniformly.
            throw new ApiException('request_failed', $e->getMessage());
        }

        $status = $response->getStatusCode();
        $raw = (string) $response->getBody();
        $decoded = $raw === '' ? [] : json_decode($raw, true);
        if (! is_array($decoded)) {
            $decoded = []; // non-object JSON body (e.g. a bare string) — treat as empty
        }

        if ($status >= 400) {
            throw new ApiException(
                (string) ($decoded['error'] ?? 'api_error'),
                (string) ($decoded['message'] ?? 'API request failed'),
                $status,
                (array) ($decoded['details'] ?? []),
            );
        }

        return $decoded;
    }
}
