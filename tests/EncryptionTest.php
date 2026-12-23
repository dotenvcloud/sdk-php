<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Encryption;
use PHPUnit\Framework\TestCase;

/**
 * Cross-language crypto vectors. The expected proof/data-key values are produced
 * by the authoritative implementation (apps/web App\Services\EncryptionService)
 * and are identical across the Go, JS and PHP SDKs.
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
        $this->assertTrue($enc->verifyKeyProof(self::KEY, self::SALT, 600000, self::EXPECTED_PROOF));
        $this->assertFalse($enc->verifyKeyProof('wrong-key', self::SALT, 600000, self::EXPECTED_PROOF));
    }

    public function test_project_key_round_trips(): void
    {
        $enc = new Encryption();
        $cipher = $enc->encryptWithProjectKey("FOO=bar\nBAZ=qux", self::KEY);
        $this->assertSame("FOO=bar\nBAZ=qux", $enc->decryptWithProjectKey($cipher, self::KEY));
    }
}
