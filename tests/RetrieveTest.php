<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use PHPUnit\Framework\TestCase;

final class RetrieveTest extends TestCase
{
    use FakesApi;

    public function test_retrieve_reads_by_default(): void
    {
        $body = ['data' => ['type' => 'secrets', 'attributes' => ['encrypted' => true, 'format' => 'env', 'levels' => ['project' => ['content' => 'cipher']]]], 'meta' => ['action' => 'read']];
        $client = $this->fakeClient([self::json($body)]);

        $result = $client->secrets->retrieve('app');

        $this->assertSame(['POST /api/v1/o/secrets/retrieve'], $this->sentRequests());
        $this->assertSame(['project' => 'app', 'action' => 'read'], $this->sentBody());
        $this->assertSame($body, $result);
    }

    public function test_retrieve_decrypts_and_merges_a_level(): void
    {
        $client = $this->fakeClient([self::json(['data' => ['attributes' => ['content' => "A=1\n"]]])]);

        $result = $client->secrets->retrieve('app', 'production', 'api', 'decrypt', 'true');

        $this->assertSame(['project' => 'app', 'target' => 'production', 'environment' => 'api', 'action' => 'decrypt', 'merge' => 'true'], $this->sentBody());
        $this->assertSame(['data' => ['attributes' => ['content' => "A=1\n"]]], $result);
    }

    public function test_writes_leave_out_an_empty_target_and_environment(): void
    {
        $client = $this->fakeClient([self::json([]), self::json([]), self::json(['data' => []]), self::json(['data' => ['purged_count' => 0]]), self::json([])]);

        $client->secrets->store('app', 'CT', '', '');
        $client->secrets->delete('app', '', '');
        $client->secretVersions->list('app', '', '');
        $client->secretVersions->purgeHistory('app', '', '');
        $client->secrets->retrieve('app', '', '');

        $this->assertSame(['project' => 'app', 'content' => 'CT'], $this->sentBody(0));
        $this->assertSame(['project' => 'app'], $this->sentBody(1));
        $this->assertSame(['project' => 'app'], $this->sentBody(2));
        $this->assertSame(['project' => 'app', 'scope' => 'level', 'confirmed' => true], $this->sentBody(3));
        $this->assertSame(['project' => 'app', 'action' => 'read'], $this->sentBody(4));
    }

    public function test_version_list_sends_paging_only_when_given(): void
    {
        $client = $this->fakeClient([self::json(['data' => []]), self::json(['data' => []])]);

        $client->secretVersions->list('app', 'production');
        $client->secretVersions->list('app', page: 2, perPage: 10);

        $this->assertSame(['project' => 'app', 'target' => 'production'], $this->sentBody(0));
        $this->assertSame(['project' => 'app', 'page' => 2, 'per_page' => 10], $this->sentBody(1));
    }
}
