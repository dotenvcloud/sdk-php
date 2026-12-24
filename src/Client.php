<?php

declare(strict_types=1);

namespace DotEnv\SDK;

use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Resources\EncryptionKeys;
use DotEnv\SDK\Resources\Secrets;
use DotEnv\SDK\Resources\SecretVersions;
use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\RetryPolicy;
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
        #[\SensitiveParameter]
        private readonly string $apiKey,
        public readonly string $organization,
        string $baseUrl = 'https://api.dotenv.cloud',
        ?HttpClient $http = null,
        float $timeout = 30.0,
        private readonly int $maxRetries = 2,
    ) {
        $this->http = $http ?? new HttpClient([
            'base_uri' => rtrim($baseUrl, '/').'/',
            'http_errors' => false,
            'timeout' => $timeout,
        ]);

        $this->secrets = new Secrets($this);
        $this->secretVersions = new SecretVersions($this);
        $this->encryptionKeys = new EncryptionKeys($this);
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'organization' => $this->organization,
            'apiKey' => '[redacted]',
        ];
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

        for ($attempt = 0; ; $attempt++) {
            $canRetry = $attempt < $this->maxRetries;
            try {
                $response = $this->http->request($method, ltrim($uri, '/'), $options);
            } catch (GuzzleException $e) {
                if ($canRetry && RetryPolicy::retriesNetworkError($method)) {
                    usleep(RetryPolicy::delayMs($attempt, '') * 1000);

                    continue;
                }
                // With http_errors disabled, anything thrown here is a transport
                // failure (ConnectException etc., which does NOT extend
                // RequestException) — wrap it so callers catch ApiException uniformly.
                throw new ApiException('request_failed', $e->getMessage());
            }

            if ($canRetry && RetryPolicy::retriesStatus($method, $response->getStatusCode())) {
                usleep(RetryPolicy::delayMs($attempt, $response->getHeaderLine('Retry-After')) * 1000);

                continue;
            }

            break;
        }

        $status = $response->getStatusCode();
        $raw = (string) $response->getBody();
        $json = $raw === '' ? [] : json_decode($raw, true);
        $decoded = Json::object($json);

        if ($status >= 400) {
            throw new ApiException(
                Json::string($decoded['error'] ?? null, 'api_error'),
                Json::string($decoded['message'] ?? null, 'API request failed'),
                $status,
                Json::object($decoded['details'] ?? null),
            );
        }

        if (! is_array($json)) {
            throw new ApiException(ApiException::INVALID_RESPONSE, 'API returned a response that is not JSON', $status);
        }

        return $decoded;
    }
}
