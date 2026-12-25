<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\Path;

/**
 * Organizations the authenticated principal can access, addressed by ULID.
 */
final class Organizations
{
    private const PATH = '/api/v1/organizations';

    public function __construct(private readonly Client $client) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(): array
    {
        $result = $this->client->request('GET', self::PATH);

        return Json::resources($result['data'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $id): array
    {
        $result = $this->client->request('GET', self::PATH.Path::of(organization: $id));

        return Json::resource($result['data'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function create(string $name): array
    {
        $result = $this->client->request('POST', self::PATH, ['name' => $name]);

        return Json::resource($result['data'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function update(string $id, string $name): array
    {
        $result = $this->client->request('PATCH', self::PATH.Path::of(organization: $id), ['name' => $name]);

        return Json::resource($result['data'] ?? null);
    }

    public function delete(string $id): void
    {
        $this->client->request('DELETE', self::PATH.Path::of(organization: $id));
    }
}
