<?php

declare(strict_types=1);

namespace DotEnv\SDK;

use DotEnv\SDK\Exceptions\DecryptionException;
use DotEnv\SDK\Exceptions\InvalidCiphertextException;
use InvalidArgumentException;
use RuntimeException;

/**
 * Mirrors the platform crypto contract shared by the server and the Go SDK. A key
 * is a RAW string, turned into the 32-byte AES-256-GCM key with PBKDF2; wire format
 * is base64(IV[12] + ciphertext + tag[16]).
 *
 * Must match the other SDKs byte-for-byte (tests/fixtures/key-proof-v2-vectors.json):
 *  - data key:  PBKDF2-HMAC-SHA256 over the RAW key (no padKey) -> 32-byte AES key.
 *  - key proof: "v2:" + base64(HMAC-SHA256(dataKey, "dotenv:key-proof:v2")).
 */
final class Encryption
{
    public const KEY_PROOF_ITERATIONS = 600000;

    public const KEY_PROOF_PREFIX = 'v2:';

    /**
     * v2 key proof, one-way over the data key. Used to verify a client-managed key.
     */
    public function deriveKeyProof(string $key, string $saltB64, int $iterations): string
    {
        return self::KEY_PROOF_PREFIX.base64_encode(
            hash_hmac('sha256', 'dotenv:key-proof:v2', $this->deriveDataKey($key, $saltB64, $iterations), true),
        );
    }

    /**
     * Pre-v2 proof format.
     *
     * @deprecated the server no longer accepts this format; use deriveKeyProof
     */
    public function deriveLegacyKeyProof(string $key, string $saltB64, int $iterations): string
    {
        $salt = base64_decode($saltB64, true);
        if ($salt === false) {
            throw new InvalidArgumentException('Invalid key proof salt');
        }
        if ($iterations <= 0) {
            $iterations = self::KEY_PROOF_ITERATIONS;
        }

        return base64_encode(hash_pbkdf2('sha256', $this->padKey($key), $salt, $iterations, 32, true));
    }

    /**
     * A random 16-byte salt and the matching v2 proof, to establish a client-managed
     * key (project create or client key rotation).
     *
     * @return array{salt: string, proof: string, iterations: int}
     */
    public function generateKeyProof(string $key): array
    {
        $salt = base64_encode(random_bytes(16));

        return [
            'salt' => $salt,
            'proof' => $this->deriveKeyProof($key, $salt, self::KEY_PROOF_ITERATIONS),
            'iterations' => self::KEY_PROOF_ITERATIONS,
        ];
    }

    /**
     * The v2 key proof in 'v2'; 'legacy' is always empty.
     *
     * @deprecated use deriveKeyProof
     *
     * @return array{legacy: string, v2: string}
     */
    public function deriveKeyProofs(string $key, string $saltB64, int $iterations): array
    {
        return [
            'legacy' => '',
            'v2' => $this->deriveKeyProof($key, $saltB64, $iterations),
        ];
    }

    /**
     * Constant-time check that a key matches a stored v2 proof. A proof in any other
     * format never matches.
     */
    public function verifyKeyProof(string $key, string $saltB64, int $iterations, string $expectedProofB64): bool
    {
        if (! str_starts_with($expectedProofB64, self::KEY_PROOF_PREFIX)) {
            return false;
        }

        return hash_equals($expectedProofB64, $this->deriveKeyProof($key, $saltB64, $iterations));
    }

    /**
     * Derive the raw 32-byte AES-256 data key from a key string + base64 salt via
     * PBKDF2 over the RAW key. Unified for server- and client-managed projects.
     */
    public function deriveDataKey(string $key, string $saltB64, int $iterations): string
    {
        if ($key === '') {
            throw new InvalidArgumentException('Encryption key must not be empty');
        }
        $salt = base64_decode($saltB64, true);
        if ($salt === false || $salt === '') {
            throw new InvalidArgumentException('Invalid data key salt');
        }
        if ($iterations <= 0) {
            $iterations = self::KEY_PROOF_ITERATIONS;
        }

        return hash_pbkdf2('sha256', $key, $salt, $iterations, 32, true);
    }

    /**
     * AES-256-GCM encrypt under the data key derived from $key, $saltB64 and
     * $iterations (the descriptor's key_check_salt and key_check_iterations).
     */
    public function encryptWithKey(string $data, string $key, string $saltB64, int $iterations): string
    {
        return $this->encryptWithDataKey($data, $this->deriveDataKey($key, $saltB64, $iterations));
    }

    /**
     * Decrypt ciphertext written by encryptWithKey.
     */
    public function decryptWithKey(string $encryptedData, string $key, string $saltB64, int $iterations): string
    {
        return $this->decryptWithDataKey($encryptedData, $this->deriveDataKey($key, $saltB64, $iterations));
    }

    /**
     * AES-256-GCM encrypt with a project key string (padded to 32 bytes).
     *
     * @deprecated use encryptWithKey
     */
    public function encryptWithProjectKey(string $data, string $key): string
    {
        if ($key === '') {
            throw new InvalidArgumentException('Project key must not be empty');
        }

        return $this->encryptWithDataKey($data, $this->padKey($key));
    }

    /**
     * AES-256-GCM decrypt with a project key string (padded to 32 bytes).
     *
     * @deprecated use decryptWithKey, or decryptWithLegacyProjectKey for data under a key without a salt
     */
    public function decryptWithProjectKey(string $encryptedData, string $key): string
    {
        return $this->decryptWithLegacyProjectKey($encryptedData, $key);
    }

    /**
     * Decrypt data written under a key that has no salt, using the key string
     * '0'-padded or truncated to 32 bytes.
     *
     * @deprecated only for data under a key without a salt; use decryptWithKey
     */
    public function decryptWithLegacyProjectKey(string $encryptedData, string $key): string
    {
        if ($key === '') {
            throw new InvalidArgumentException('Project key must not be empty');
        }

        return $this->decryptWithDataKey($encryptedData, $this->padKey($key));
    }

    /**
     * AES-256-GCM encrypt with a pre-derived 32-byte key.
     */
    public function encryptWithDataKey(string $data, string $keyBytes): string
    {
        if (strlen($keyBytes) !== 32) {
            throw new InvalidArgumentException('Data key must be 32 bytes');
        }

        $iv = random_bytes(12);
        $tag = '';
        $encrypted = openssl_encrypt($data, 'aes-256-gcm', $keyBytes, OPENSSL_RAW_DATA, $iv, $tag);
        if ($encrypted === false) {
            throw new RuntimeException('Encryption failed: '.(openssl_error_string() ?: 'unknown'));
        }

        return base64_encode($iv.$encrypted.$tag);
    }

    /**
     * AES-256-GCM decrypt with a pre-derived 32-byte key.
     */
    public function decryptWithDataKey(string $encryptedData, string $keyBytes): string
    {
        if (strlen($keyBytes) !== 32) {
            throw new InvalidArgumentException('Data key must be 32 bytes');
        }

        $data = base64_decode($encryptedData, true);
        if ($data === false || strlen($data) < 12 + 16) {
            throw new InvalidCiphertextException('Invalid encrypted data format');
        }

        $iv = substr($data, 0, 12);
        $tag = substr($data, -16);
        $ciphertext = substr($data, 12, -16);

        $decrypted = openssl_decrypt($ciphertext, 'aes-256-gcm', $keyBytes, OPENSSL_RAW_DATA, $iv, $tag);
        if ($decrypted === false) {
            throw new DecryptionException('Decryption failed: '.(openssl_error_string() ?: 'unknown'));
        }

        return $decrypted;
    }

    /**
     * Pad/truncate a key to exactly 32 bytes (str_pad with '0', then slice).
     */
    private function padKey(string $key): string
    {
        return substr(str_pad($key, 32, '0'), 0, 32);
    }
}
