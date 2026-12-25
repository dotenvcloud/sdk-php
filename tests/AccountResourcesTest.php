<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Exceptions\ValidationException;
use PHPUnit\Framework\TestCase;

final class AccountResourcesTest extends TestCase
{
    use FakesApi;

    /**
     * @return array<string, mixed>
     */
    private static function organization(string $ulid, string $name): array
    {
        return [
            'type' => 'organizations',
            'id' => $ulid,
            'attributes' => ['name' => $name, 'slug' => 'acme', 'plan_name' => 'free', 'status' => 'active'],
            'relationships' => ['owner' => ['data' => ['type' => 'users', 'id' => '1']]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function apiKey(string $id): array
    {
        return ['id' => $id, 'name' => 'CI', 'abilities' => ['secret:read'], 'last_used_at' => null, 'expires_at' => null, 'created_at' => '2026-01-01T00:00:00Z'];
    }

    public function test_organizations_crud(): void
    {
        $client = $this->fakeClient([
            self::json(['data' => [self::organization('01A', 'Acme')]]),
            self::json(['data' => self::organization('01A', 'Acme')]),
            self::json(['data' => self::organization('01B', 'Beta')], 201),
            self::json(['data' => self::organization('01B', 'Gamma')]),
            self::json(null, 204),
        ]);

        $list = $client->organizations->list();
        $one = $client->organizations->get('01A');
        $created = $client->organizations->create('Beta');
        $updated = $client->organizations->update('01B', 'Gamma');
        $client->organizations->delete('01B');

        $this->assertSame([
            'GET /api/v1/organizations',
            'GET /api/v1/organizations/01A',
            'POST /api/v1/organizations',
            'PATCH /api/v1/organizations/01B',
            'DELETE /api/v1/organizations/01B',
        ], $this->sentRequests());
        $acme = ['id' => '01A', 'name' => 'Acme', 'slug' => 'acme', 'plan_name' => 'free', 'status' => 'active'];
        $this->assertSame([$acme], $list);
        $this->assertSame($acme, $one);
        $this->assertSame(['name' => 'Beta'], $this->sentBody(2));
        $this->assertSame('01B', $created['id']);
        $this->assertSame(['name' => 'Gamma'], $this->sentBody(3));
        $this->assertSame('Gamma', $updated['name']);
    }

    public function test_organizations_need_no_client_organization(): void
    {
        $client = $this->fakeClient([self::json(['data' => []])], organization: '');

        $this->assertSame([], $client->organizations->list());
        $this->assertSame(['GET /api/v1/organizations'], $this->sentRequests());
    }

    public function test_api_keys_list_returns_the_page_of_keys(): void
    {
        $client = $this->fakeClient([
            self::json(['data' => [self::apiKey('01K')], 'links' => [], 'meta' => ['current_page' => 1]]),
            self::json(['data' => []]),
        ]);

        $keys = $client->apiKeys->list('01A');
        $client->apiKeys->list('01A', page: 2, perPage: 50);

        $this->assertSame([
            'GET /api/v1/organizations/01A/api-keys',
            'GET /api/v1/organizations/01A/api-keys?page=2&per_page=50',
        ], $this->sentRequests());
        $this->assertSame([self::apiKey('01K')], $keys);
    }

    public function test_api_keys_create_returns_the_token_once(): void
    {
        $token = ['name' => 'CI', 'token' => '1|secret', 'abilities' => ['secret:read'], 'expires_at' => null];
        $client = $this->fakeClient([self::json(['token' => $token, 'message' => 'API key created successfully.'], 201)]);

        $created = $client->apiKeys->create('01A', 'CI', ['secret:read']);

        $this->assertSame(['POST /api/v1/organizations/01A/api-keys'], $this->sentRequests());
        $this->assertSame(['name' => 'CI', 'abilities' => ['secret:read']], $this->sentBody());
        $this->assertSame($token, $created);
    }

    public function test_api_keys_create_with_an_expiry_date(): void
    {
        $client = $this->fakeClient([self::json(['token' => []], 201)]);

        $client->apiKeys->create('01A', 'CI', ['*'], '2027-06-30');

        $this->assertSame(['name' => 'CI', 'abilities' => ['*'], 'expiration' => 'custom', 'expires_at' => '2027-06-30'], $this->sentBody());
    }

    public function test_api_keys_update_delete_and_rotate(): void
    {
        $client = $this->fakeClient([
            self::json(['data' => ['name' => 'Deploy'] + self::apiKey('01K')]),
            self::json(null, 204),
            self::json(['data' => ['success' => true, 'message' => 'API token created successfully', 'token' => '2|fresh', 'api_key' => self::apiKey('01N')]]),
        ]);

        $updated = $client->apiKeys->update('01A', '01K', 'Deploy');
        $client->apiKeys->delete('01A', '01K');
        $rotated = $client->apiKeys->rotate('01A', '01M');

        $this->assertSame([
            'PUT /api/v1/organizations/01A/api-keys/01K',
            'DELETE /api/v1/organizations/01A/api-keys/01K',
            'POST /api/v1/organizations/01A/api-keys/01M/rotate',
        ], $this->sentRequests());
        $this->assertSame(['name' => 'Deploy'], $this->sentBody());
        $this->assertSame('Deploy', $updated['name']);
        $this->assertSame(self::apiKey('01N') + ['token' => '2|fresh'], $rotated);
    }

    public function test_api_keys_reject_an_empty_organization_before_sending(): void
    {
        $client = $this->fakeClient([]);

        try {
            $client->apiKeys->list('');
            $this->fail('expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(ApiException::ORGANIZATION_REQUIRED, $e->errorCode);
            $this->assertSame(['organization' => ['organization is required']], $e->errors);
        }
        $this->assertSame([], $this->sent);
    }

    public function test_user_get_returns_the_user_and_its_organizations(): void
    {
        $client = $this->fakeClient([self::json([
            'data' => [
                'type' => 'users',
                'id' => '42',
                'attributes' => ['name' => 'Ada', 'email' => 'ada@example.test', 'is_verified' => true],
                'relationships' => ['organizations' => ['data' => [['type' => 'organizations', 'id' => '01A']]]],
            ],
            'included' => [
                ['type' => 'organizations', 'id' => '01A', 'attributes' => ['ulid' => '01A', 'name' => 'Acme', 'slug' => 'acme', 'role' => 'owner']],
                ['type' => 'teams', 'id' => 'T1', 'attributes' => ['name' => 'Ops']],
            ],
        ])], organization: '');

        $user = $client->user->get();

        $this->assertSame(['GET /api/v1/user'], $this->sentRequests());
        $this->assertSame([
            'id' => '42',
            'name' => 'Ada',
            'email' => 'ada@example.test',
            'is_verified' => true,
            'organizations' => [['id' => '01A', 'ulid' => '01A', 'name' => 'Acme', 'slug' => 'acme', 'role' => 'owner']],
        ], $user);
    }
}
