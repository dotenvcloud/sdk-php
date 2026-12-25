<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use PHPUnit\Framework\TestCase;

final class RotateClientKeysTest extends TestCase
{
    use FakesApi;

    public function test_sends_the_re_encrypted_secrets_and_the_new_proof(): void
    {
        $data = ['count' => 2, 'new_key_version' => 4, 'history_policy' => 'keep', 'reencrypt_progress_id' => null];
        $client = $this->fakeClient([self::json(['success' => true, 'message' => 'Encryption key rotated successfully', 'data' => $data])]);

        $result = $client->encryptionKeys->rotateClientKeys(
            'app',
            [['id' => 11, 'content' => 'CT1'], ['id' => 12, 'content' => 'CT2']],
            'v2:proof',
            'c2FsdA==',
            600000,
        );

        $this->assertSame(['POST /api/v1/o/app/secrets/rotate-client-keys'], $this->sentRequests());
        $this->assertSame([
            'secrets' => [['id' => 11, 'content' => 'CT1'], ['id' => 12, 'content' => 'CT2']],
            'key_check' => 'v2:proof',
            'key_check_salt' => 'c2FsdA==',
            'key_check_iterations' => 600000,
        ], $this->sentBody());
        $this->assertSame($data, $result);
    }

    public function test_sends_the_history_policy_when_given(): void
    {
        $client = $this->fakeClient([self::json(['success' => true, 'data' => ['reencrypt_progress_id' => 7]])]);

        $result = $client->encryptionKeys->rotateClientKeys('app', [['id' => 11, 'content' => 'CT1']], 'v2:proof', 'c2FsdA==', 600000, 're_encrypt');

        $body = $this->sentBody();
        $this->assertIsArray($body);
        $this->assertSame('re_encrypt', $body['history_policy']);
        $this->assertSame(['reencrypt_progress_id' => 7], $result);
    }
}
