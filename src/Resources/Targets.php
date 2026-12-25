<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\Path;

/**
 * Deployment targets of a project.
 */
final class Targets
{
    public function __construct(private readonly Client $client) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(string $project): array
    {
        $result = $this->client->request('GET', $this->client->organizationPath(Path::of(project: $project).'/targets'));

        return Json::resources($result['data'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $project, string $target): array
    {
        $result = $this->client->request('GET', $this->client->organizationPath(Path::of(project: $project, target: $target)));

        return Json::resource($result['data'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function create(string $project, string $name, ?string $description = null): array
    {
        $result = $this->client->request('POST', $this->client->organizationPath(Path::of(project: $project).'/targets'), array_filter([
            'name' => $name,
            'description' => $description,
        ], fn ($v): bool => $v !== null));

        return Json::resource($result['data'] ?? null);
    }

    /**
     * Update the given fields only.
     *
     * @return array<string, mixed>
     */
    public function update(string $project, string $target, ?string $name = null, ?string $description = null, ?string $slug = null): array
    {
        $result = $this->client->request('PATCH', $this->client->organizationPath(Path::of(project: $project, target: $target)), array_filter([
            'name' => $name,
            'description' => $description,
            'slug' => $slug,
        ], fn ($v): bool => $v !== null));

        return Json::resource($result['data'] ?? null);
    }

    public function delete(string $project, string $target): void
    {
        $this->client->request('DELETE', $this->client->organizationPath(Path::of(project: $project, target: $target)));
    }
}
