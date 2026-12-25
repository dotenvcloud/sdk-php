<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\Path;

/**
 * An organization's API keys. The full token is returned only by create and rotate.
 */
final class ApiKeys
{
    public function __construct(private readonly Client $client) {}

    /**
     * One page of keys; without $page or $perPage the server's defaults apply.
     *
     * @return array<int, array<string, mixed>>
     */
    public function list(string $organization, ?int $page = null, ?int $perPage = null): array
    {
        $query = http_build_query(array_filter(['page' => $page, 'per_page' => $perPage], fn ($v): bool => $v !== null));
        $result = $this->client->request('GET', self::path($organization).($query !== '' ? "?{$query}" : ''));

        return Json::objects($result['data'] ?? null);
    }

    /**
     * $abilities are permission names, or ['*'] for all. $expiresAt is a date; the key
     * never expires without one.
     *
     * @param  list<string>  $abilities
     * @return array<string, mixed> { name, token, abilities, expires_at }
     */
    public function create(string $organization, string $name, array $abilities, ?string $expiresAt = null): array
    {
        $expiry = $expiresAt !== null ? ['expiration' => 'custom', 'expires_at' => $expiresAt] : [];
        $result = $this->client->request('POST', self::path($organization), ['name' => $name, 'abilities' => $abilities] + $expiry);

        return Json::object($result['token'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function update(string $organization, string $keyId, string $name): array
    {
        $result = $this->client->request('PUT', self::path($organization).Path::of(key: $keyId), ['name' => $name]);

        return Json::object($result['data'] ?? null);
    }

    public function delete(string $organization, string $keyId): void
    {
        $this->client->request('DELETE', self::path($organization).Path::of(key: $keyId));
    }

    /**
     * Replace the key's token, keeping its name and abilities.
     *
     * @return array<string, mixed> the key's fields plus the new token
     */
    public function rotate(string $organization, string $keyId): array
    {
        $result = $this->client->request('POST', self::path($organization).Path::of(key: $keyId).'/rotate');
        $data = Json::object($result['data'] ?? null);

        return Json::object($data['api_key'] ?? null) + ['token' => $data['token'] ?? null];
    }

    private static function path(string $organization): string
    {
        return '/api/v1/organizations'.Path::of(organization: Client::requireOrganization($organization)).'/api-keys';
    }
}
