<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\Level;
use DotEnv\SDK\Support\Path;

/**
 * Secret backup/version history.
 */
final class SecretVersions
{
    public function __construct(private readonly Client $client) {}

    /**
     * List version history for a level. Without $page or $perPage the server's defaults apply.
     *
     * @return array<string, mixed> { data: [...], meta: {...} }
     */
    public function list(string $project, ?string $target = null, ?string $environment = null, ?int $page = null, ?int $perPage = null): array
    {
        return $this->client->request('POST', $this->client->organizationPath('/secrets/versions'), Level::fields($project, $target, $environment) + array_filter([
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
        return $this->client->request('GET', $this->client->organizationPath('/secrets/versions'.Path::id($versionId, 'version')));
    }

    /**
     * Restore a version. For client-managed old-key versions pass the re-encrypted
     * content and the current key's $keyProofV2 (see Encryption::deriveKeyProof);
     * $keyProof is deprecated and sent only when not empty.
     *
     * @return array<string, mixed>
     */
    public function restore(int|string $versionId, ?string $content = null, ?string $keyProof = null, ?string $keyProofV2 = null): array
    {
        $body = array_filter([
            'content' => $content,
            'key_proof' => $keyProof !== '' ? $keyProof : null,
            'key_proof_v2' => $keyProofV2,
        ], fn ($v): bool => $v !== null);

        return $this->client->request('POST', $this->client->organizationPath('/secrets/versions'.Path::id($versionId, 'version').'/restore'), $body ?: null);
    }

    /**
     * Pass $force to delete a version the server reports as version_protected.
     */
    public function delete(int|string $versionId, bool $force = false): void
    {
        $query = $force ? '?force=1' : '';
        $this->client->request('DELETE', $this->client->organizationPath('/secrets/versions'.Path::id($versionId, 'version').$query));
    }

    /**
     * Purge history for a level or the whole project. Returns the count purged.
     */
    public function purgeHistory(string $project, ?string $target = null, ?string $environment = null, string $scope = 'level'): int
    {
        $result = $this->client->request('POST', $this->client->organizationPath('/secrets/versions/purge'), Level::fields($project, $target, $environment) + [
            'scope' => $scope,
            'confirmed' => true,
        ]);

        $count = Json::object($result['data'] ?? null)['purged_count'] ?? 0;

        return is_int($count) ? $count : 0;
    }
}
