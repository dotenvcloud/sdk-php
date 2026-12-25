<?php

declare(strict_types=1);

namespace DotEnv\SDK\Resources;

use DotEnv\SDK\Client;
use DotEnv\SDK\Support\Json;

/**
 * The authenticated user.
 */
final class User
{
    public function __construct(private readonly Client $client) {}

    /**
     * The user's fields plus organizations: each membership's id, ulid, name, slug and role.
     *
     * @return array<string, mixed>
     */
    public function get(): array
    {
        $result = $this->client->request('GET', '/api/v1/user');
        $organizations = array_filter(Json::objects($result['included'] ?? null), fn (array $item): bool => ($item['type'] ?? null) === 'organizations');

        return Json::resource($result['data'] ?? null) + ['organizations' => Json::resources(array_values($organizations))];
    }
}
