<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use PHPUnit\Framework\TestCase;

final class HierarchyResourcesTest extends TestCase
{
    use FakesApi;

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private static function single(string $type, string $id, array $attributes): array
    {
        return ['jsonapi' => ['version' => '1.0'], 'data' => ['type' => $type, 'id' => $id, 'attributes' => $attributes]];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private static function collection(string $type, array $items): array
    {
        return ['jsonapi' => ['version' => '1.0'], 'data' => array_map(fn (array $a): array => ['type' => $type, 'attributes' => $a], $items), 'meta' => ['count' => count($items)]];
    }

    public function test_projects_list_flattens_each_resource(): void
    {
        $client = $this->fakeClient([self::json(self::collection('projects', [
            ['id' => 7, 'name' => 'App', 'slug' => 'app', 'encryption_type' => 'server', 'target_count' => 2],
        ]))]);

        $projects = $client->projects->list();

        $this->assertSame(['GET /api/v1/o/projects'], $this->sentRequests());
        $this->assertSame([['id' => '7', 'name' => 'App', 'slug' => 'app', 'encryption_type' => 'server', 'target_count' => 2]], $projects);
    }

    public function test_projects_get_takes_the_resource_id(): void
    {
        $client = $this->fakeClient([self::json(self::single('projects', '7', ['id' => 7, 'name' => 'App', 'slug' => 'app']))]);

        $project = $client->projects->get('app');

        $this->assertSame(['GET /api/v1/o/app'], $this->sentRequests());
        $this->assertSame(['id' => '7', 'name' => 'App', 'slug' => 'app'], $project);
    }

    public function test_projects_create_sends_a_server_managed_project_with_defaults(): void
    {
        $client = $this->fakeClient([self::json(self::single('projects', '8', ['name' => 'API']), 201)]);

        $project = $client->projects->create('API');

        $this->assertSame(['POST /api/v1/o/projects'], $this->sentRequests());
        $this->assertSame(['name' => 'API'], $this->sentBody());
        $this->assertSame(['id' => '8', 'name' => 'API'], $project);
    }

    public function test_projects_create_sends_the_client_managed_key_proof(): void
    {
        $client = $this->fakeClient([self::json(self::single('projects', '8', ['name' => 'API']), 201)]);

        $client->projects->create(
            'API',
            description: 'Backend',
            secretFormat: 'env',
            storageMode: 'client',
            keyHint: 'vault',
            keyCheck: 'v2:proof',
            keyCheckSalt: 'c2FsdA==',
            keyCheckIterations: 600000,
        );

        $this->assertSame([
            'name' => 'API',
            'description' => 'Backend',
            'secret_format' => 'env',
            'storage_mode' => 'client',
            'key_hint' => 'vault',
            'key_check' => 'v2:proof',
            'key_check_salt' => 'c2FsdA==',
            'key_check_iterations' => 600000,
        ], $this->sentBody());
    }

    public function test_projects_create_sends_an_explicit_server_key(): void
    {
        $client = $this->fakeClient([self::json(self::single('projects', '8', []), 201)]);

        $client->projects->create('API', storageMode: 'server', encryptionKey: 'k3y');

        $this->assertSame(['name' => 'API', 'storage_mode' => 'server', 'encryption_key' => 'k3y'], $this->sentBody());
    }

    public function test_projects_update_sends_only_the_given_fields(): void
    {
        $client = $this->fakeClient([self::json(self::single('projects', '7', ['name' => 'New']))]);

        $project = $client->projects->update('app', name: 'New');

        $this->assertSame(['PATCH /api/v1/o/app'], $this->sentRequests());
        $this->assertSame(['name' => 'New'], $this->sentBody());
        $this->assertSame(['id' => '7', 'name' => 'New'], $project);
    }

    public function test_projects_update_can_rename_the_slug(): void
    {
        $client = $this->fakeClient([self::json(self::single('projects', '7', []))]);

        $client->projects->update('app', description: 'D', slug: 'app-2');

        $this->assertSame(['description' => 'D', 'slug' => 'app-2'], $this->sentBody());
    }

    public function test_projects_delete(): void
    {
        $client = $this->fakeClient([self::json(null, 204)]);

        $client->projects->delete('app');

        $this->assertSame(['DELETE /api/v1/o/app'], $this->sentRequests());
        $this->assertNull($this->sentBody());
    }

    public function test_targets_crud(): void
    {
        $client = $this->fakeClient([
            self::json(self::collection('targets', [['id' => 3, 'name' => 'Production', 'slug' => 'production']])),
            self::json(self::single('targets', '3', ['id' => 3, 'slug' => 'production', 'environment_count' => 1])),
            self::json(self::single('targets', '4', ['name' => 'Staging']), 201),
            self::json(self::single('targets', '4', ['name' => 'Stage'])),
            self::json(null, 204),
        ]);

        $list = $client->targets->list('app');
        $one = $client->targets->get('app', 'production');
        $created = $client->targets->create('app', 'Staging', 'Pre-release');
        $updated = $client->targets->update('app', 'staging', name: 'Stage', slug: 'stage');
        $client->targets->delete('app', 'stage');

        $this->assertSame([
            'GET /api/v1/o/app/targets',
            'GET /api/v1/o/app/production',
            'POST /api/v1/o/app/targets',
            'PATCH /api/v1/o/app/staging',
            'DELETE /api/v1/o/app/stage',
        ], $this->sentRequests());
        $this->assertSame([['id' => '3', 'name' => 'Production', 'slug' => 'production']], $list);
        $this->assertSame(['id' => '3', 'slug' => 'production', 'environment_count' => 1], $one);
        $this->assertSame(['name' => 'Staging', 'description' => 'Pre-release'], $this->sentBody(2));
        $this->assertSame(['id' => '4', 'name' => 'Staging'], $created);
        $this->assertSame(['name' => 'Stage', 'slug' => 'stage'], $this->sentBody(3));
        $this->assertSame(['id' => '4', 'name' => 'Stage'], $updated);
    }

    public function test_targets_create_without_a_description(): void
    {
        $client = $this->fakeClient([self::json(self::single('targets', '4', []), 201)]);

        $client->targets->create('app', 'Staging');

        $this->assertSame(['name' => 'Staging'], $this->sentBody());
    }

    public function test_environments_crud(): void
    {
        $client = $this->fakeClient([
            self::json(self::collection('environments', [['id' => 9, 'name' => 'API', 'slug' => 'api', 'status' => 'active']])),
            self::json(self::single('environments', '9', ['id' => 9, 'slug' => 'api', 'is_production' => true])),
            self::json(self::single('environments', '10', ['name' => 'Web']), 201),
            self::json(self::single('environments', '10', ['status' => 'inactive'])),
            self::json(null, 204),
        ]);

        $list = $client->environments->list('app', 'production');
        $one = $client->environments->get('app', 'production', 'api');
        $created = $client->environments->create('app', 'production', 'Web', 'active', 'Frontend');
        $updated = $client->environments->update('app', 'production', 'web', status: 'inactive', description: 'Old', slug: 'web-old');
        $client->environments->delete('app', 'production', 'web-old');

        $this->assertSame([
            'GET /api/v1/o/app/production/environments',
            'GET /api/v1/o/app/production/api',
            'POST /api/v1/o/app/production/environments',
            'PATCH /api/v1/o/app/production/web',
            'DELETE /api/v1/o/app/production/web-old',
        ], $this->sentRequests());
        $this->assertSame([['id' => '9', 'name' => 'API', 'slug' => 'api', 'status' => 'active']], $list);
        $this->assertSame(['id' => '9', 'slug' => 'api', 'is_production' => true], $one);
        $this->assertSame(['name' => 'Web', 'status' => 'active', 'description' => 'Frontend'], $this->sentBody(2));
        $this->assertSame(['id' => '10', 'name' => 'Web'], $created);
        $this->assertSame(['status' => 'inactive', 'description' => 'Old', 'slug' => 'web-old'], $this->sentBody(3));
        $this->assertSame(['id' => '10', 'status' => 'inactive'], $updated);
    }

    public function test_environments_update_name_only(): void
    {
        $client = $this->fakeClient([self::json(self::single('environments', '10', []))]);

        $client->environments->update('app', 'production', 'web', name: 'Website');

        $this->assertSame(['name' => 'Website'], $this->sentBody());
    }
}
