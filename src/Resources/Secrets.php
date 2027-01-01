<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\Level;
use DotEnv\SDK\Support\Path;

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
        $levels = ['project' => $project];
        if ($target !== null && $target !== '') {
            $levels['target'] = $target;
            if ($environment !== null && $environment !== '') {
                $levels['environment'] = $environment;
            }
        }

        return $this->client->request('GET', $this->client->organizationPath(Path::of(...$levels).'/secrets'));
    }

    /**
     * Read through the retrieve endpoint. $action is 'read', 'decrypt' or 'key:retrieve';
     * $merge ('true', 'false' or 'both') needs the 'decrypt' action.
     *
     * @return array<string, mixed>
     */
    public function retrieve(string $project, ?string $target = null, ?string $environment = null, string $action = 'read', ?string $merge = null): array
    {
        return $this->client->request('POST', $this->client->organizationPath('/secrets/retrieve'), Level::fields($project, $target, $environment) + array_filter([
            'action' => $action,
            'merge' => $merge,
        ], fn ($v): bool => $v !== null));
    }

    /**
     * Store (upsert) the already-encrypted blob for a level. The result names the level
     * written and its slug as source. For a client-managed project pass $keyProofV2
     * (see Encryption::deriveKeyProof); $keyProof is deprecated and sent only when not empty.
     *
     * @return array{data: array{type: string, level: string, source: string, bytes: int}, message: string}
     */
    public function store(string $project, string $content, ?string $target = null, ?string $environment = null, ?string $keyProof = null, bool $noBackup = false, ?string $keyProofV2 = null): array
    {
        $result = $this->client->request('POST', $this->client->organizationPath('/secrets/store'), Level::fields($project, $target, $environment) + array_filter([
            'content' => $content,
            'key_proof' => $keyProof !== '' ? $keyProof : null,
            'key_proof_v2' => $keyProofV2,
            'no_backup' => $noBackup ?: null,
        ], fn ($v): bool => $v !== null));
        $data = Json::object($result['data'] ?? null);

        return [
            'data' => [
                'type' => Json::string($data['type'] ?? null, ''),
                'level' => Json::string($data['level'] ?? null, ''),
                'source' => Json::string($data['source'] ?? null, ''),
                'bytes' => is_int($data['bytes'] ?? null) ? $data['bytes'] : 0,
            ],
            'message' => Json::string($result['message'] ?? null, ''),
        ];
    }

    /**
     * Delete (clear) the blob for a level. no_backup additionally purges history
     * and hard-deletes.
     */
    public function delete(string $project, ?string $target = null, ?string $environment = null, bool $noBackup = false): void
    {
        $this->client->request('POST', $this->client->organizationPath('/secrets/delete'), Level::fields($project, $target, $environment) + array_filter([
            'no_backup' => $noBackup ?: null,
            'confirmed' => $noBackup ?: null,
        ], fn ($v): bool => $v !== null));
    }
}
