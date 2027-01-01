<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Encryption;
use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\Path;

/**
 * Encryption key descriptor, history and re-encryption.
 */
final class EncryptionKeys
{
    public function __construct(private readonly Client $client) {}

    /**
     * The project's active key descriptor: the key for server-managed projects,
     * key_check_salt and key_check_iterations for client-managed ones.
     *
     * @return array<string, mixed>
     */
    public function get(string $project): array
    {
        $result = $this->client->request('GET', $this->client->organizationPath(Path::of(project: $project).'/encryption-key'));
        $data = Json::object($result['data'] ?? null);
        $content = Json::object($data['attributes'] ?? null)['content'] ?? null;
        $descriptor = is_string($content) ? json_decode($content, true) : null;

        if (! is_array($descriptor)) {
            throw new ApiException(ApiException::INVALID_RESPONSE, 'encryption key descriptor is not JSON', 200);
        }

        return array_filter(['id' => $data['id'] ?? null], fn ($v): bool => $v !== null) + Json::object($descriptor['key'] ?? null);
    }

    /**
     * List the project's key version history (newest first).
     *
     * @return array<int, array<string, mixed>>
     */
    public function history(string $project): array
    {
        $result = $this->client->request('GET', $this->client->organizationPath(Path::of(project: $project).'/encryption-key/history'));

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

        return $this->client->request('POST', $this->client->organizationPath(Path::of(project: $project).'/encryption-key/rotate'), $body);
    }

    /**
     * Rotate a client-managed key. $secrets are the current secrets re-encrypted under the
     * new key, and the key check fields are the new key's proof (see
     * Encryption::generateKeyProof). $historyPolicy is 'keep' or 're_encrypt'.
     *
     * @param  list<array{id: int|string, content: string}>  $secrets
     * @return array<string, mixed> { count, new_key_version, history_policy, reencrypt_progress_id }
     */
    public function rotateClientKeys(string $project, array $secrets, string $keyCheck, string $keyCheckSalt, int $keyCheckIterations, ?string $historyPolicy = null): array
    {
        $result = $this->client->request('POST', $this->client->organizationPath(Path::of(project: $project).'/secrets/rotate-client-keys'), array_filter([
            'secrets' => $secrets,
            'key_check' => $keyCheck,
            'key_check_salt' => $keyCheckSalt,
            'key_check_iterations' => $keyCheckIterations,
            'history_policy' => $historyPolicy,
        ], fn ($v): bool => $v !== null));

        return Json::object($result['data'] ?? null);
    }

    /**
     * List client-managed historical versions awaiting re-encryption.
     *
     * @return array<string, mixed> { data: [...], meta: { remaining } }
     */
    public function pendingReencrypt(string $project, int $limit = 50): array
    {
        return $this->client->request('POST', $this->client->organizationPath(Path::of(project: $project).'/secrets/re-encrypt-history/pending'), [
            'limit' => $limit,
        ]);
    }

    /**
     * Submit versions re-encrypted under the current key, proven by the current key's
     * v2 proof (see Encryption::deriveKeyProof). A v2 proof in $keyProof is sent as the
     * v2 proof when $keyProofV2 is null; a proof in any other format is deprecated.
     *
     * @param  array<int, array{id: int, content: string}>  $versions
     * @return array<string, mixed> { data: { updated, remaining } }
     */
    public function submitReencrypted(string $project, array $versions, string $keyProof, ?string $keyProofV2 = null): array
    {
        if ($keyProofV2 === null && str_starts_with($keyProof, Encryption::KEY_PROOF_PREFIX)) {
            [$keyProof, $keyProofV2] = ['', $keyProof];
        }

        return $this->client->request('POST', $this->client->organizationPath(Path::of(project: $project).'/secrets/re-encrypt-history'), array_filter([
            'versions' => $versions,
            'key_proof' => $keyProof !== '' ? $keyProof : null,
            'key_proof_v2' => $keyProofV2,
        ], fn ($v): bool => $v !== null));
    }
}
