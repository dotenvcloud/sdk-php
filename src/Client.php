<?php

declare(strict_types=1);

namespace DotEnv\SDK;

use Composer\InstalledVersions;
use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Exceptions\ValidationException;
use DotEnv\SDK\Resources\ApiKeys;
use DotEnv\SDK\Resources\EncryptionKeys;
use DotEnv\SDK\Resources\Environments;
use DotEnv\SDK\Resources\Organizations;
use DotEnv\SDK\Resources\Projects;
use DotEnv\SDK\Resources\Secrets;
use DotEnv\SDK\Resources\SecretVersions;
use DotEnv\SDK\Resources\Targets;
use DotEnv\SDK\Resources\User;
use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\Path;
use DotEnv\SDK\Support\RetryPolicy;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;
use InvalidArgumentException;

/**
 * DotEnv API client. Mirrors the contract spoken by the Go SDK and CLI.
 */
final class Client
{
    public const PACKAGE = 'dotenvcloud/sdk';

    public readonly Secrets $secrets;

    public readonly SecretVersions $secretVersions;

    public readonly EncryptionKeys $encryptionKeys;

    public readonly Projects $projects;

    public readonly Targets $targets;

    public readonly Environments $environments;

    public readonly Organizations $organizations;

    public readonly ApiKeys $apiKeys;

    public readonly User $user;

    private readonly HttpClient $http;

    private readonly string $userAgent;

    public function __construct(
        #[\SensitiveParameter]
        private readonly string $apiKey,
        public readonly string $organization,
        string $baseUrl = 'https://api.dotenv.cloud',
        ?HttpClient $http = null,
        float $timeout = 30.0,
        private readonly int $maxRetries = 3,
    ) {
        $url = parse_url($baseUrl);
        if (! in_array($url['scheme'] ?? null, ['http', 'https'], true) || ($url['host'] ?? '') === '') {
            throw new InvalidArgumentException("Invalid base URL \"{$baseUrl}\": must be an http or https URL with a host");
        }

        $this->userAgent = 'dotenv-php-sdk/'.self::version();
        $this->http = $http ?? new HttpClient([
            'base_uri' => rtrim($baseUrl, '/').'/',
            'http_errors' => false,
            'timeout' => $timeout,
        ]);

        $this->secrets = new Secrets($this);
        $this->secretVersions = new SecretVersions($this);
        $this->encryptionKeys = new EncryptionKeys($this);
        $this->projects = new Projects($this);
        $this->targets = new Targets($this);
        $this->environments = new Environments($this);
        $this->organizations = new Organizations($this);
        $this->apiKeys = new ApiKeys($this);
        $this->user = new User($this);
    }

    /**
     * The API path under this client's organization.
     */
    public function organizationPath(string $path): string
    {
        return '/api/v1'.Path::of(organization: self::requireOrganization($this->organization)).$path;
    }

    public static function requireOrganization(string $organization): string
    {
        if ($organization === '') {
            throw new ValidationException(ApiException::ORGANIZATION_REQUIRED, 'organization is required', 0, [], [
                'organization' => ['organization is required'],
            ]);
        }

        return $organization;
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
                'User-Agent' => $this->userAgent,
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
                // http_errors is disabled, so only transport errors throw.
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
            throw ApiException::fromResponse($status, $decoded, $response->getHeaderLine('Retry-After'));
        }

        if (! is_array($json)) {
            throw new ApiException(ApiException::INVALID_RESPONSE, 'API returned a response that is not JSON', $status);
        }

        return $decoded;
    }

    private static function version(): string
    {
        $version = InstalledVersions::isInstalled(self::PACKAGE) ? InstalledVersions::getPrettyVersion(self::PACKAGE) : null;
        if ($version === null || ! preg_match('/^v?\d+\.\d+\.\d+(-[0-9A-Za-z.]+)?$/', $version)) {
            return 'dev';
        }

        return ltrim($version, 'v');
    }
}
