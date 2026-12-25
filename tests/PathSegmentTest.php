<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Client;
use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Exceptions\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PathSegmentTest extends TestCase
{
    use FakesApi;

    /**
     * @return iterable<string, array{string, \Closure(Client): mixed}>
     */
    public static function unsafeCalls(): iterable
    {
        yield 'project climbing to an organization' => ['project', fn (Client $c) => $c->projects->delete('../organizations/V')];
        yield 'project climbing to another org' => ['project', fn (Client $c) => $c->projects->delete('../V/app')];
        yield 'project with a slash' => ['project', fn (Client $c) => $c->projects->delete('app/prod')];
        yield 'project with an encoded slash' => ['project', fn (Client $c) => $c->projects->delete('app%2Fprod')];
        yield 'project with a backslash' => ['project', fn (Client $c) => $c->projects->get('app\\prod')];
        yield 'project with a fragment' => ['project', fn (Client $c) => $c->projects->get('app#x')];
        yield 'empty project' => ['project', fn (Client $c) => $c->projects->update('', name: 'x')];
        yield 'empty target on delete' => ['target', fn (Client $c) => $c->targets->delete('app', '')];
        yield 'empty target on update' => ['target', fn (Client $c) => $c->targets->update('app', '', name: 'x')];
        yield 'dot target' => ['target', fn (Client $c) => $c->targets->delete('app', '.')];
        yield 'dot-dot target on get' => ['target', fn (Client $c) => $c->targets->get('app', '..')];
        yield 'empty environment' => ['environment', fn (Client $c) => $c->environments->delete('app', 'prod', '')];
        yield 'dot-dot environment' => ['environment', fn (Client $c) => $c->environments->delete('app', 'prod', '..')];
        yield 'dot environment on update' => ['environment', fn (Client $c) => $c->environments->update('app', 'prod', '.', name: 'x')];
        yield 'environment climbing in a secrets read' => ['environment', fn (Client $c) => $c->secrets->get('app', 'prod', '../..')];
        yield 'project with a query in an encryption key read' => ['project', fn (Client $c) => $c->encryptionKeys->get('app?x=1')];
        yield 'project in a client key rotation' => ['project', fn (Client $c) => $c->encryptionKeys->rotateClientKeys('..', [], 'p', 's', 1)];
        yield 'key id climbing to an organization' => ['key', fn (Client $c) => $c->apiKeys->delete('A', '../../V')];
        yield 'empty key id' => ['key', fn (Client $c) => $c->apiKeys->rotate('A', '')];
        yield 'organization id reaching api keys' => ['organization', fn (Client $c) => $c->organizations->delete('V/api-keys/K')];
        yield 'empty organization id' => ['organization', fn (Client $c) => $c->organizations->get('')];
        yield 'api keys organization with a slash' => ['organization', fn (Client $c) => $c->apiKeys->list('A/x')];
        yield 'version id with a query' => ['version', fn (Client $c) => $c->secretVersions->delete('5?force=1')];
        yield 'version id zero' => ['version', fn (Client $c) => $c->secretVersions->get(0)];
        yield 'negative version id' => ['version', fn (Client $c) => $c->secretVersions->restore(-3)];
        yield 'version id that is not a number' => ['version', fn (Client $c) => $c->secretVersions->get('abc')];
    }

    /**
     * @param  \Closure(Client): mixed  $call
     */
    #[DataProvider('unsafeCalls')]
    public function test_unsafe_segment_is_rejected_before_sending(string $field, \Closure $call): void
    {
        $client = $this->fakeClient([]);

        try {
            $call($client);
            $this->fail('expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(ApiException::INVALID_PATH_SEGMENT, $e->errorCode);
            $this->assertSame(0, $e->status);
            $this->assertSame([$field], array_keys($e->errors));
        }
        $this->assertSame([], $this->sent);
    }

    public function test_client_organization_with_a_slash_is_rejected(): void
    {
        $client = $this->fakeClient([], organization: 'A/../V');

        $this->expectException(ValidationException::class);

        $client->projects->list();
    }

    public function test_other_characters_are_encoded(): void
    {
        $client = $this->fakeClient([self::json(['data' => []]), self::json(['data' => []])]);

        $client->projects->get('my app');
        $client->secretVersions->get('42');

        $this->assertSame(['GET /api/v1/o/my%20app', 'GET /api/v1/o/secrets/versions/42'], $this->sentRequests());
    }
}
