<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\Path;

/**
 * Projects in the client's organization.
 */
final class Projects
{
    public function __construct(private readonly Client $client) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function list(): array
    {
        $result = $this->client->request('GET', $this->client->organizationPath('/projects'));

        return Json::resources($result['data'] ?? null);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $project): array
    {
        $result = $this->client->request('GET', $this->client->organizationPath(Path::of(project: $project)));

        return Json::resource($result['data'] ?? null);
    }

    /**
     * Create a project. $storageMode is 'server' (the default) or 'client'; a client-managed
     * project needs $keyCheck, $keyCheckSalt and $keyCheckIterations.
     *
     * @return array<string, mixed>
     */
    public function create(
        string $name,
        ?string $description = null,
        ?string $secretFormat = null,
        ?string $storageMode = null,
        #[\SensitiveParameter]
        ?string $encryptionKey = null,
        ?string $keyHint = null,
        ?string $keyCheck = null,
        ?string $keyCheckSalt = null,
        ?int $keyCheckIterations = null,
    ): array {
        $result = $this->client->request('POST', $this->client->organizationPath('/projects'), array_filter([
            'name' => $name,
            'description' => $description,
            'secret_format' => $secretFormat,
            'storage_mode' => $storageMode,
            'encryption_key' => $encryptionKey,
            'key_hint' => $keyHint,
            'key_check' => $keyCheck,
            'key_check_salt' => $keyCheckSalt,
            'key_check_iterations' => $keyCheckIterations,
        ], fn ($v): bool => $v !== null));

        return Json::resource($result['data'] ?? null);
    }

    /**
     * Update the given fields only.
     *
     * @return array<string, mixed>
     */
    public function update(string $project, ?string $name = null, ?string $description = null, ?string $slug = null): array
    {
        $result = $this->client->request('PATCH', $this->client->organizationPath(Path::of(project: $project)), array_filter([
            'name' => $name,
            'description' => $description,
            'slug' => $slug,
        ], fn ($v): bool => $v !== null));

        return Json::resource($result['data'] ?? null);
    }

    public function delete(string $project): void
    {
        $this->client->request('DELETE', $this->client->organizationPath(Path::of(project: $project)));
    }
}
