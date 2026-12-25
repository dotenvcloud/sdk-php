<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\Path;

/**
 * Environments of a target.
 */
final class Environments
{
    public function __construct(private readonly Client $client) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(string $project, string $target): array
    {
        $result = $this->client->request('GET', $this->client->organizationPath(Path::of(project: $project, target: $target).'/environments'));

        return Json::resources($result['data'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $project, string $target, string $environment): array
    {
        $result = $this->client->request('GET', $this->client->organizationPath(Path::of(project: $project, target: $target, environment: $environment)));

        return Json::resource($result['data'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function create(string $project, string $target, string $name, ?string $status = null, ?string $description = null): array
    {
        $result = $this->client->request('POST', $this->client->organizationPath(Path::of(project: $project, target: $target).'/environments'), array_filter([
            'name' => $name,
            'status' => $status,
            'description' => $description,
        ], fn ($v): bool => $v !== null));

        return Json::resource($result['data'] ?? null);
    }

    /**
     * Update the given fields only.
     *
     * @return array<string, mixed>
     */
    public function update(
        string $project,
        string $target,
        string $environment,
        ?string $name = null,
        ?string $status = null,
        ?string $description = null,
        ?string $slug = null,
    ): array {
        $result = $this->client->request('PATCH', $this->client->organizationPath(Path::of(project: $project, target: $target, environment: $environment)), array_filter([
            'name' => $name,
            'status' => $status,
            'description' => $description,
            'slug' => $slug,
        ], fn ($v): bool => $v !== null));

        return Json::resource($result['data'] ?? null);
    }

    public function delete(string $project, string $target, string $environment): void
    {
        $this->client->request('DELETE', $this->client->organizationPath(Path::of(project: $project, target: $target, environment: $environment)));
    }
}
