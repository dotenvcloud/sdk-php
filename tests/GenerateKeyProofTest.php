<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Encryption;
use DotEnv\SDK\Support\Json;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GenerateKeyProofTest extends TestCase
{
    /** @return iterable<string, array{string, string, string, int}> */
    public static function goGenerated(): iterable
    {
        $raw = json_decode((string) file_get_contents(__DIR__.'/fixtures/go-generated-key-proofs.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach (Json::objects($raw) as $v) {
            $iterations = $v['iterations'] ?? null;
            yield Json::string($v['key'] ?? null, '') => [
                Json::string($v['key'] ?? null, ''),
                Json::string($v['salt'] ?? null, ''),
                Json::string($v['proof'] ?? null, ''),
                is_int($iterations) ? $iterations : 0,
            ];
        }
    }

    #[DataProvider('goGenerated')]
    public function test_matches_the_go_sdk_output(string $key, string $salt, string $proof, int $iterations): void
    {
        $enc = new Encryption();

        $this->assertSame(Encryption::KEY_PROOF_ITERATIONS, $iterations);
        $this->assertSame(16, strlen((string) base64_decode($salt, true)));
        $this->assertSame($proof, $enc->deriveKeyProof($key, $salt, $iterations));
    }

    public function test_generates_a_random_salt_and_its_v2_proof(): void
    {
        $enc = new Encryption();

        $first = $enc->generateKeyProof('correct horse battery staple');
        $second = $enc->generateKeyProof('correct horse battery staple');

        $this->assertSame(Encryption::KEY_PROOF_ITERATIONS, $first['iterations']);
        $this->assertSame(16, strlen((string) base64_decode($first['salt'], true)));
        $this->assertStringStartsWith(Encryption::KEY_PROOF_PREFIX, $first['proof']);
        $this->assertSame($enc->deriveKeyProof('correct horse battery staple', $first['salt'], $first['iterations']), $first['proof']);
        $this->assertNotSame($first['salt'], $second['salt']);
    }
}
