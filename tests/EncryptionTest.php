<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Encryption;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Cross-language crypto vectors. The expected proof/data-key values are produced
 * by the platform's server implementation and are identical across the Go, JS
 * and PHP SDKs.
 */
final class EncryptionTest extends TestCase
{
    private const SALT = 'AAAAAAAAAAAAAAAAAAAAAA=='; // 16 zero bytes
    private const KEY = 'my-secret-key';
    private const EXPECTED_PROOF = 't1blQrcqLOrq70tPts7ZMKO93Yb14kmiSEmfJ2yhLUU=';
    private const EXPECTED_DATA_KEY = '63b130/bcmRACdUDPor1auEY8TlSGiqtxAJOatrrznw=';

    public function test_derive_legacy_key_proof_matches_vector(): void
    {
        $proof = (new Encryption())->deriveLegacyKeyProof(self::KEY, self::SALT, 600000);
        $this->assertSame(self::EXPECTED_PROOF, $proof);
    }

    public function test_derive_data_key_matches_vector(): void
    {
        $dataKey = base64_encode((new Encryption())->deriveDataKey(self::KEY, self::SALT, 600000));
        $this->assertSame(self::EXPECTED_DATA_KEY, $dataKey);
    }

    public function test_verify_key_proof(): void
    {
        $enc = new Encryption();
        $proof = $enc->deriveKeyProof(self::KEY, self::SALT, 600000);
        $this->assertTrue($enc->verifyKeyProof(self::KEY, self::SALT, 600000, $proof));
        $this->assertFalse($enc->verifyKeyProof('wrong-key', self::SALT, 600000, $proof));
    }

    public function test_verify_key_proof_rejects_a_legacy_format_proof(): void
    {
        $enc = new Encryption();
        $this->assertFalse($enc->verifyKeyProof(self::KEY, self::SALT, 600000, self::EXPECTED_PROOF));
        $this->assertFalse($enc->verifyKeyProof(self::KEY, 'not base64!', 600000, self::EXPECTED_PROOF));
    }

    public function test_project_key_round_trips(): void
    {
        $enc = new Encryption();
        $cipher = $enc->encryptWithProjectKey("FOO=bar\nBAZ=qux", self::KEY);
        $this->assertSame("FOO=bar\nBAZ=qux", $enc->decryptWithProjectKey($cipher, self::KEY));
    }

    public function test_key_helpers_use_the_derived_data_key(): void
    {
        $enc = new Encryption();
        $dataKey = $enc->deriveDataKey(self::KEY, self::SALT, 600000);

        $cipher = $enc->encryptWithKey("FOO=bar\nBAZ=qux", self::KEY, self::SALT, 600000);
        $this->assertSame("FOO=bar\nBAZ=qux", $enc->decryptWithDataKey($cipher, $dataKey));
        $this->assertSame("FOO=bar\nBAZ=qux", $enc->decryptWithKey($cipher, self::KEY, self::SALT, 600000));
        $this->assertSame('A=1', $enc->decryptWithKey($enc->encryptWithDataKey('A=1', $dataKey), self::KEY, self::SALT, 600000));
    }

    public function test_key_helpers_reject_an_empty_key(): void
    {
        $enc = new Encryption();
        $cipher = $enc->encryptWithKey('A=1', self::KEY, self::SALT, 1000);

        foreach ([
            fn (): string => $enc->encryptWithKey('A=1', '', self::SALT, 1000),
            fn (): string => $enc->decryptWithKey($cipher, '', self::SALT, 1000),
            fn (): string => $enc->deriveDataKey('', self::SALT, 1000),
        ] as $call) {
            try {
                $call();
                $this->fail('An empty key was accepted');
            } catch (InvalidArgumentException $e) {
                $this->assertSame('Encryption key must not be empty', $e->getMessage());
            }
        }
    }

    public function test_encrypt_with_data_key_rejects_a_key_that_is_not_32_bytes(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Data key must be 32 bytes');

        (new Encryption())->encryptWithDataKey('A=1', str_repeat("\x07", 31));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function legacyKeys(): array
    {
        return ['shorter than 32 bytes' => [self::KEY], 'longer than 32 bytes' => [str_repeat('k', 40)]];
    }

    #[DataProvider('legacyKeys')]
    public function test_decrypt_with_legacy_project_key_reads_data_under_the_padded_key(string $key): void
    {
        $enc = new Encryption();
        $cipher = $enc->encryptWithDataKey('FOO=bar', substr(str_pad($key, 32, '0'), 0, 32));

        $this->assertSame('FOO=bar', $enc->decryptWithLegacyProjectKey($cipher, $key));
        $this->assertSame('FOO=bar', $enc->decryptWithProjectKey($cipher, $key));
    }

    public function test_decrypt_with_legacy_project_key_rejects_an_empty_key(): void
    {
        $enc = new Encryption();
        $cipher = $enc->encryptWithProjectKey('FOO=bar', self::KEY);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Project key must not be empty');

        $enc->decryptWithLegacyProjectKey($cipher, '');
    }
}
