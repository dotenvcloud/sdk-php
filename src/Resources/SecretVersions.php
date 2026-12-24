<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Support\Json;

/**
 * Secret backup/version history.
 */
final class SecretVersions
{
    public function __construct(private readonly Client $client) {}

    /**
     * List version history for a level.
     *
     * @return array<string, mixed> { data: [...], meta: {...} }
     */
    public function list(string $project, ?string $target = null, ?string $environment = null, int $page = 1, int $perPage = 25): array
    {
        return $this->client->request('POST', "/api/v1/{$this->client->organization}/secrets/versions", array_filter([
            'project' => $project,
            'target' => $target,
            'environment' => $environment,
            'page' => $page,
            'per_page' => $perPage,
        ], fn ($v): bool => $v !== null));
    }

    /**
     * Fetch a single version (encrypted content + key descriptor).
     *
     * @return array<string, mixed>
     */
    public function get(int|string $versionId): array
    {
        return $this->client->request('GET', "/api/v1/{$this->client->organization}/secrets/versions/{$versionId}");
    }

    /**
     * Restore a version. For client-managed old-key versions pass the re-encrypted
     * content and current key proof.
     *
     * @return array<string, mixed>
     */
    public function restore(int|string $versionId, ?string $content = null, ?string $keyProof = null, ?string $keyProofV2 = null): array
    {
        $body = array_filter([
            'content' => $content,
            'key_proof' => $keyProof,
            'key_proof_v2' => $keyProofV2,
        ], fn ($v): bool => $v !== null);

        return $this->client->request('POST', "/api/v1/{$this->client->organization}/secrets/versions/{$versionId}/restore", $body ?: null);
    }

    /**
     * Pass $force to delete a version the server reports as version_protected.
     */
    public function delete(int|string $versionId, bool $force = false): void
    {
        $query = $force ? '?force=1' : '';
        $this->client->request('DELETE', "/api/v1/{$this->client->organization}/secrets/versions/{$versionId}{$query}");
    }

    /**
     * Purge history for a level or the whole project. Returns the count purged.
     */
    public function purgeHistory(string $project, ?string $target = null, ?string $environment = null, string $scope = 'level'): int
    {
        $result = $this->client->request('POST', "/api/v1/{$this->client->organization}/secrets/versions/purge", array_filter([
            'project' => $project,
            'target' => $target,
            'environment' => $environment,
            'scope' => $scope,
            'confirmed' => true,
        ], fn ($v): bool => $v !== null));

        $count = Json::object($result['data'] ?? null)['purged_count'] ?? 0;

        return is_int($count) ? $count : 0;
    }
}
