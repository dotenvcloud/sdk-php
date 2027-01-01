<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Encryption;
use DotEnv\SDK\Exceptions\DecryptionException;
use DotEnv\SDK\Exceptions\InvalidCiphertextException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DecryptFailuresTest extends TestCase
{
    private const KEY = 'my-secret-key';

    /**
     * @return array<string, array{int}>
     */
    public static function tamperedBytes(): array
    {
        return ['the IV' => [0], 'the ciphertext' => [14], 'the tag' => [-1]];
    }

    #[DataProvider('tamperedBytes')]
    public function test_a_tampered_byte_fails_decryption(int $offset): void
    {
        $enc = new Encryption();
        $dataKey = str_repeat("\x07", 32);
        $raw = (string) base64_decode($enc->encryptWithDataKey('FOO=bar', $dataKey), true);
        $index = ($offset + strlen($raw)) % strlen($raw);
        $raw[$index] = chr(ord($raw[$index]) ^ 0x01);

        $this->expectException(DecryptionException::class);
        $this->expectExceptionMessage('Decryption failed');

        $enc->decryptWithDataKey(base64_encode($raw), $dataKey);
    }

    public function test_a_different_data_key_fails_decryption(): void
    {
        $enc = new Encryption();
        $cipher = $enc->encryptWithDataKey('FOO=bar', str_repeat("\x07", 32));

        $this->expectException(DecryptionException::class);
        $this->expectExceptionMessage('Decryption failed');

        $enc->decryptWithDataKey($cipher, str_repeat("\x08", 32));
    }

    public function test_a_different_project_key_fails_decryption(): void
    {
        $enc = new Encryption();
        $cipher = $enc->encryptWithProjectKey('FOO=bar', self::KEY);

        $this->expectException(DecryptionException::class);
        $this->expectExceptionMessage('Decryption failed');

        $enc->decryptWithProjectKey($cipher, 'another-key');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedInput(): array
    {
        return [
            'shorter than IV and tag' => [base64_encode(str_repeat("\0", 27))],
            'empty' => [''],
            'not base64' => ['not base64!'],
        ];
    }

    #[DataProvider('malformedInput')]
    public function test_malformed_input_is_rejected_before_decryption(string $input): void
    {
        $this->expectException(InvalidCiphertextException::class);
        $this->expectExceptionMessage('Invalid encrypted data format');

        (new Encryption())->decryptWithDataKey($input, str_repeat("\x07", 32));
    }

    public function test_iv_and_tag_with_no_ciphertext_fails_decryption(): void
    {
        $this->expectException(DecryptionException::class);
        $this->expectExceptionMessage('Decryption failed');

        (new Encryption())->decryptWithDataKey(base64_encode(str_repeat("\0", 28)), str_repeat("\x07", 32));
    }

    public function test_typed_decryption_failures_keep_their_previous_parents(): void
    {
        $this->assertInstanceOf(RuntimeException::class, new DecryptionException('Decryption failed'));
        $this->assertInstanceOf(InvalidArgumentException::class, new InvalidCiphertextException('Invalid encrypted data format'));
    }

    public function test_a_data_key_that_is_not_32_bytes_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Data key must be 32 bytes');

        (new Encryption())->decryptWithDataKey(base64_encode(str_repeat("\0", 40)), str_repeat("\x07", 16));
    }
}
