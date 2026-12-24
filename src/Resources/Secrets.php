<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;

/**
 * Per-level encrypted secrets blob.
 */
final class Secrets
{
    public function __construct(private readonly Client $client) {}

    /**
     * Read each level's stored content. $environment is used only together with $target.
     *
     * @return array<string, mixed>
     */
    public function get(string $project, ?string $target = null, ?string $environment = null): array
    {
        $path = "/api/v1/{$this->client->organization}/{$project}";
        if ($target !== null && $target !== '') {
            $path .= "/{$target}";
            if ($environment !== null && $environment !== '') {
                $path .= "/{$environment}";
            }
        }

        return $this->client->request('GET', "{$path}/secrets");
    }

    /**
     * Store (upsert) the already-encrypted blob for a level.
     *
     * @return array<string, mixed>
     */
    public function store(string $project, string $content, ?string $target = null, ?string $environment = null, ?string $keyProof = null, bool $noBackup = false, ?string $keyProofV2 = null): array
    {
        return $this->client->request('POST', "/api/v1/{$this->client->organization}/secrets/store", array_filter([
            'project' => $project,
            'target' => $target,
            'environment' => $environment,
            'content' => $content,
            'key_proof' => $keyProof,
            'key_proof_v2' => $keyProofV2,
            'no_backup' => $noBackup ?: null,
        ], fn ($v): bool => $v !== null));
    }

    /**
     * Delete (clear) the blob for a level. no_backup additionally purges history
     * and hard-deletes.
     */
    public function delete(string $project, ?string $target = null, ?string $environment = null, bool $noBackup = false): void
    {
        $this->client->request('POST', "/api/v1/{$this->client->organization}/secrets/delete", array_filter([
            'project' => $project,
            'target' => $target,
            'environment' => $environment,
            'no_backup' => $noBackup ?: null,
            'confirmed' => $noBackup ?: null,
        ], fn ($v): bool => $v !== null));
    }
}
