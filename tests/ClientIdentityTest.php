<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Client;
use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Exceptions\ValidationException;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ClientIdentityTest extends TestCase
{
    use FakesApi;

    public function test_requests_name_the_sdk_and_its_version(): void
    {
        $this->fakeClient([self::json([])])->request('GET', 'x');

        $this->assertMatchesRegularExpression('#^dotenv-php-sdk/(dev|\d+\.\d+\.\d+(-[0-9A-Za-z.]+)?)$#', $this->sent[0]->getHeaderLine('User-Agent'));
        $this->assertSame('1', $this->sent[0]->getHeaderLine('X-API-Version'));
    }

    public function test_an_empty_organization_is_rejected_before_any_request(): void
    {
        $client = $this->fakeClient([], organization: '');

        foreach ([
            fn () => $client->secrets->get('app'),
            fn () => $client->secrets->store('app', 'CT'),
            fn () => $client->secrets->retrieve('app'),
            fn () => $client->secretVersions->list('app'),
            fn () => $client->encryptionKeys->get('app'),
            fn () => $client->projects->list(),
            fn () => $client->targets->list('app'),
            fn () => $client->environments->list('app', 'production'),
        ] as $call) {
            try {
                $call();
                $this->fail('expected ValidationException');
            } catch (ValidationException $e) {
                $this->assertSame(ApiException::ORGANIZATION_REQUIRED, $e->errorCode);
                $this->assertSame(0, $e->status);
                $this->assertSame(['organization' => ['organization is required']], $e->errors);
            }
        }
        $this->assertSame([], $this->sent);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidBaseUrls(): array
    {
        return [
            'no scheme' => ['api.dotenv.cloud'],
            'other scheme' => ['ftp://api.dotenv.cloud'],
            'no host' => ['https://'],
            'empty' => [''],
        ];
    }

    #[DataProvider('invalidBaseUrls')]
    public function test_an_invalid_base_url_is_rejected(string $baseUrl): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Client('k', 'o', $baseUrl);
    }

    public function test_http_and_https_base_urls_are_accepted(): void
    {
        $this->assertSame('o', (new Client('k', 'o', 'http://localhost:8000'))->organization);
        $this->assertSame('o', (new Client('k', 'o', 'https://api.dotenv.cloud/'))->organization);
    }
}
