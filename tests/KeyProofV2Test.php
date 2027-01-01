<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Client;
use DotEnv\SDK\Encryption;
use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Support\Json;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

final class KeyProofV2Test extends TestCase
{
    use FakesApi;

    /**
     * @return array{salt: string, iterations: int, cases: list<array<string, string>>}
     */
    private static function vectors(): array
    {
        $raw = Json::object(json_decode((string) file_get_contents(__DIR__.'/fixtures/key-proof-v2-vectors.json'), true, flags: JSON_THROW_ON_ERROR));
        $cases = [];
        foreach (Json::objects($raw['cases'] ?? null) as $case) {
            $cases[] = array_filter($case, is_string(...));
        }

        return [
            'salt' => Json::string($raw['salt_b64'] ?? null, ''),
            'iterations' => is_int($raw['iterations'] ?? null) ? $raw['iterations'] : 0,
            'cases' => $cases,
        ];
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

        $this->assertSame($case['data_key_b64'], base64_encode($enc->deriveDataKey($case['key'], $v['salt'], $v['iterations'])));
        $this->assertSame($case['proof_v2'], $enc->deriveKeyProof($case['key'], $v['salt'], $v['iterations']));
        $this->assertSame($case['proof_v1_bytes'], $enc->deriveLegacyKeyProof($case['key'], $v['salt'], $v['iterations']));
    }

    public function test_key_proofs_return_only_the_v2_proof_and_verify_accepts_only_v2(): void
    {
        $v = self::vectors();
        $case = $v['cases'][0];
        $enc = new Encryption();

        $proofs = $enc->deriveKeyProofs($case['key'], $v['salt'], $v['iterations']);
        $this->assertSame(['legacy' => '', 'v2' => $case['proof_v2']], $proofs);

        $this->assertTrue($enc->verifyKeyProof($case['key'], $v['salt'], $v['iterations'], $case['proof_v2']));
        $this->assertFalse($enc->verifyKeyProof('wrong', $v['salt'], $v['iterations'], $case['proof_v2']));
        $this->assertFalse($enc->verifyKeyProof($case['key'], $v['salt'], $v['iterations'], $case['proof_v1_bytes']));
    }

    public function test_writes_omit_the_legacy_proof_when_none_is_passed(): void
    {
        $client = $this->fakeClient(array_fill(0, 5, self::json(['data' => ['updated' => 1, 'remaining' => 0]])));
        $proofs = (new Encryption())->deriveKeyProofs('k', 'AAAAAAAAAAAAAAAAAAAAAA==', 1000);

        $client->secrets->store('p', 'C', keyProofV2: 'v2:NEW');
        $client->secrets->store('p', 'C', keyProof: $proofs['legacy'], keyProofV2: $proofs['v2']);
        $client->secretVersions->restore(1, 'C', keyProofV2: 'v2:NEW');
        $client->secretVersions->restore(1, 'C', $proofs['legacy'], $proofs['v2']);
        $client->secretVersions->restore(1);

        foreach ([0, 1, 2, 3] as $i) {
            $body = Json::object($this->sentBody($i));
            $this->assertArrayNotHasKey('key_proof', $body);
            $this->assertStringStartsWith('v2:', Json::string($body['key_proof_v2'] ?? null, ''));
            $this->assertSame('C', $body['content'] ?? null);
        }
        $this->assertNull($this->sentBody(4));
    }

    /**
     * @return array<string, array{string, ?string, array<string, string>}>
     */
    public static function reencryptProofs(): array
    {
        return [
            'a v2 proof in the first position' => ['v2:X', null, ['key_proof_v2' => 'v2:X']],
            'an empty legacy proof' => ['', 'v2:X', ['key_proof_v2' => 'v2:X']],
            'a legacy proof only' => ['LEGACY', null, ['key_proof' => 'LEGACY']],
            'both proofs' => ['LEGACY', 'v2:X', ['key_proof' => 'LEGACY', 'key_proof_v2' => 'v2:X']],
        ];
    }

    /** @param array<string, string> $expected */
    #[DataProvider('reencryptProofs')]
    public function test_submit_reencrypted_sends_the_v2_proof(string $keyProof, ?string $keyProofV2, array $expected): void
    {
        $client = $this->fakeClient([self::json(['data' => ['updated' => 1, 'remaining' => 0]])]);

        $client->encryptionKeys->submitReencrypted('p', [['id' => 1, 'content' => 'C']], $keyProof, $keyProofV2);

        $this->assertSame(['versions' => [['id' => 1, 'content' => 'C']]] + $expected, $this->sentBody());
    }

    public function test_writes_send_the_v2_proof(): void
    {
        $bodies = [];
        $stack = HandlerStack::create(new MockHandler(array_fill(0, 3, new Response(200, [], '{"data":{"updated":1,"remaining":0}}'))));
        $stack->push(Middleware::mapRequest(function (RequestInterface $request) use (&$bodies): RequestInterface {
            $bodies[] = Json::object(json_decode((string) $request->getBody(), true));

            return $request;
        }));
        $client = new Client('k', 'o', 'https://api.example.test', new HttpClient(['handler' => $stack, 'http_errors' => false]));

        $client->secrets->store('p', 'C', keyProof: 'LEGACY', keyProofV2: 'v2:NEW');
        $client->encryptionKeys->submitReencrypted('p', [['id' => 1, 'content' => 'C']], 'LEGACY', 'v2:NEW');
        $client->secretVersions->restore(1, 'C', 'LEGACY', 'v2:NEW');

        $this->assertCount(3, $bodies);
        foreach ($bodies as $body) {
            $this->assertSame('LEGACY', $body['key_proof'] ?? null);
            $this->assertSame('v2:NEW', $body['key_proof_v2'] ?? null);
        }
    }

    public function test_client_outdated_code_constant(): void
    {
        $this->assertSame('key_proof_client_outdated', ApiException::KEY_PROOF_CLIENT_OUTDATED);
    }
}
