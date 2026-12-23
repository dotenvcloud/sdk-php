<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Client;
use DotEnv\SDK\Encryption;
use DotEnv\SDK\Exceptions\ApiException;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class KeyProofV2Test extends TestCase
{
    /** @return array<string, mixed> */
    private static function vectors(): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/fixtures/key-proof-v2-vectors.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function cases(): iterable
    {
        foreach (self::vectors()['cases'] as $case) {
            yield $case['name'] => [$case];
        }
    }

    /** @param array<string, string> $case */
    #[DataProvider('cases')]
    public function test_shared_vectors(array $case): void
    {
        $v = self::vectors();
        $enc = new Encryption();

        $this->assertSame($case['data_key_b64'], base64_encode($enc->deriveDataKey($case['key'], $v['salt_b64'], $v['iterations'])));
        $this->assertSame($case['proof_v2'], $enc->deriveKeyProof($case['key'], $v['salt_b64'], $v['iterations']));
        $this->assertSame($case['proof_v1_bytes'], $enc->deriveLegacyKeyProof($case['key'], $v['salt_b64'], $v['iterations']));
    }

    public function test_key_proofs_and_verify_accept_both_formats(): void
    {
        $v = self::vectors();
        $case = $v['cases'][0];
        $enc = new Encryption();

        $proofs = $enc->deriveKeyProofs($case['key'], $v['salt_b64'], $v['iterations']);
        $this->assertSame(['legacy' => $case['proof_v1_bytes'], 'v2' => $case['proof_v2']], $proofs);

        foreach ($proofs as $stored) {
            $this->assertTrue($enc->verifyKeyProof($case['key'], $v['salt_b64'], $v['iterations'], $stored));
            $this->assertFalse($enc->verifyKeyProof('wrong', $v['salt_b64'], $v['iterations'], $stored));
        }
    }

    public function test_writes_send_the_v2_proof(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler(array_fill(0, 3, new Response(200, [], '{"data":{"updated":1,"remaining":0}}'))));
        $stack->push(Middleware::history($history));
        $client = new Client('k', 'o', 'https://api.example.test', new HttpClient(['handler' => $stack, 'http_errors' => false]));

        $client->secrets->store('p', 'C', keyProof: 'LEGACY', keyProofV2: 'v2:NEW');
        $client->encryptionKeys->submitReencrypted('p', [['id' => 1, 'content' => 'C']], 'LEGACY', 'v2:NEW');
        $client->secretVersions->restore(1, 'C', 'LEGACY', 'v2:NEW');

        foreach ($history as $entry) {
            $body = json_decode((string) $entry['request']->getBody(), true);
            $this->assertSame('LEGACY', $body['key_proof']);
            $this->assertSame('v2:NEW', $body['key_proof_v2']);
        }
        $this->assertCount(3, $history);
    }

    public function test_client_outdated_code_constant(): void
    {
        $this->assertSame('key_proof_client_outdated', ApiException::KEY_PROOF_CLIENT_OUTDATED);
    }
}
