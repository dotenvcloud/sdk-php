<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Support\Json;

/**
 * Encryption key descriptor, history and re-encryption.
 */
final class EncryptionKeys
{
    public function __construct(private readonly Client $client) {}

    /**
     * List the project's key version history (newest first).
     *
     * @return array<int, array<string, mixed>>
     */
    public function history(string $project): array
    {
        $result = $this->client->request('GET', "/api/v1/{$this->client->organization}/{$project}/encryption-key/history");

        return Json::objects($result['data'] ?? null);
    }

    /**
     * Rotate a server-managed key. $historyPolicy is 'keep' or 're_encrypt'.
     *
     * @return array<string, mixed>
     */
    public function rotate(string $project, ?string $historyPolicy = null): array
    {
        $body = $historyPolicy !== null ? ['history_policy' => $historyPolicy] : null;

        return $this->client->request('POST', "/api/v1/{$this->client->organization}/{$project}/encryption-key/rotate", $body);
    }

    /**
     * List client-managed historical versions awaiting re-encryption.
     *
     * @return array<string, mixed> { data: [...], meta: { remaining } }
     */
    public function pendingReencrypt(string $project, int $limit = 50): array
    {
        return $this->client->request('POST', "/api/v1/{$this->client->organization}/{$project}/secrets/re-encrypt-history/pending", [
            'limit' => $limit,
        ]);
    }

    /**
     * Submit versions re-encrypted under the current key.
     *
     * @param  array<int, array{id: int, content: string}>  $versions
     * @return array<string, mixed> { data: { updated, remaining } }
     */
    public function submitReencrypted(string $project, array $versions, string $keyProof, ?string $keyProofV2 = null): array
    {
        return $this->client->request('POST', "/api/v1/{$this->client->organization}/{$project}/secrets/re-encrypt-history", array_filter([
            'versions' => $versions,
            'key_proof' => $keyProof,
            'key_proof_v2' => $keyProofV2,
        ], fn ($v): bool => $v !== null));
    }
}
