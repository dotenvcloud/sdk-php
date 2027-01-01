# DotEnv PHP SDK

PHP client for the [DotEnv](https://dotenv.cloud) API, with the platform's client-side encryption helpers. Requires PHP 8.3+ with `ext-json` and `ext-openssl`.

```bash
composer require dotenvcloud/sdk
```

## Client

```php
use DotEnv\SDK\Client;

$client = new Client(
    apiKey: getenv('DOTENV_API_KEY'),
    organization: '01j...',              // organization ULID, lowercase
    // baseUrl: 'https://api.dotenv.cloud',
    // timeout: 30.0,                    // seconds, for the default HTTP client
    // maxRetries: 3,                    // see "Retries" below
);
```

`baseUrl` must be an `http` or `https` URL with a host. A preconfigured `GuzzleHttp\Client` can be passed as `http:`; it must set `http_errors => false` and its own `base_uri`, and `baseUrl` and `timeout` then do not apply to it.

Every request sends `User-Agent: dotenv-php-sdk/<version>` (`dev` when the installed version is not a release). Org-scoped calls throw a `ValidationException` before sending anything when the client's `organization` is empty.

Every call returns the decoded JSON (or `void`/`int` as noted) and throws `ApiException` on failure. JSON:API resources (projects, targets, environments, organizations, the user) are returned flattened: the resource's attributes plus its `id` as a string.

**Retries**: a 429 is retried for any method, honouring `Retry-After` up to 30 seconds. A 500/502/503/504 or a transport error is retried only for GET, HEAD, OPTIONS, PUT and DELETE, never POST or PATCH, with exponential backoff (1s, 2s, 4s, plus jitter). A `Retry-After` header on a retried 5xx is honoured too. Up to 3 retries; `maxRetries: 0` turns them off. Because a DELETE is retried after a transport error, a delete whose first attempt succeeded can end in a `NotFoundException`.

## Resources

### `$client->secrets`

| Method | Request |
|---|---|
| `get($project, $target, $environment)` | `GET /api/v1/{org}/{project}[/{target}[/{environment}]]/secrets`, each level's stored `content` and its secret `id` (older servers send no `id`) |
| `retrieve($project, $target, $environment, $action = 'read', $merge)` | `POST /api/v1/{org}/secrets/retrieve`; `$action` is `'read'`, `'decrypt'` or `'key:retrieve'`, `$merge` (`'true'`, `'false'` or `'both'`) needs `'decrypt'` |
| `store($project, $content, $target, $environment, $keyProof, $noBackup, $keyProofV2)` | `POST /api/v1/{org}/secrets/store` |
| `delete($project, $target, $environment, $noBackup)` | `POST /api/v1/{org}/secrets/delete` |

`$content` is the level's content as stored: encrypt it first (see Encryption), and for client-managed projects pass the v2 key proof as `$keyProofV2` (`$keyProof` is deprecated; it is sent only when not empty). An empty `$target` or `$environment` is not sent. `store` returns the level written as `data.level`, its slug as `data.source` and the stored size as `data.bytes`.

`retrieve` with `'decrypt'` has the server decrypt a server-managed project; `data.attributes.content` holds the merged content when `$merge` is `'true'` or `'both'`, and `data.attributes.levels` the individual levels when it is `'false'` or `'both'`.

### `$client->secretVersions`

| Method | Request |
|---|---|
| `list($project, $target, $environment, $page, $perPage)` | `POST /api/v1/{org}/secrets/versions`; without `$page`/`$perPage` the server's defaults apply (50 per page; this SDK used to send 25) |
| `get($versionId)` | `GET /api/v1/{org}/secrets/versions/{id}` |
| `restore($versionId, $content, $keyProof, $keyProofV2)` | `POST /api/v1/{org}/secrets/versions/{id}/restore`; pass the v2 proof as `$keyProofV2` (`$keyProof` is deprecated) |
| `delete($versionId, $force = false)` | `DELETE /api/v1/{org}/secrets/versions/{id}`; `force` deletes a `version_protected` version |
| `purgeHistory($project, $target, $environment, $scope = 'level')` | `POST /api/v1/{org}/secrets/versions/purge`, returns the number purged |

### `$client->encryptionKeys`

| Method | Request |
|---|---|
| `get($project)` | `GET /api/v1/{org}/{project}/encryption-key`: `managed`, `version`, `key_check_salt` and `key_check_iterations` in both modes, plus `key` for server-managed projects |
| `history($project)` | `GET /api/v1/{org}/{project}/encryption-key/history` |
| `rotate($project, $historyPolicy)` | `POST /api/v1/{org}/{project}/encryption-key/rotate` (`'keep'` or `'re_encrypt'`) |
| `rotateClientKeys($project, $secrets, $keyCheck, $keyCheckSalt, $keyCheckIterations, $historyPolicy)` | `POST /api/v1/{org}/{project}/secrets/rotate-client-keys`; returns `count`, `new_key_version`, `history_policy`, `reencrypt_progress_id` |
| `pendingReencrypt($project, $limit = 50)` | `POST /api/v1/{org}/{project}/secrets/re-encrypt-history/pending` |
| `submitReencrypted($project, $versions, $keyProof, $keyProofV2)` | `POST /api/v1/{org}/{project}/secrets/re-encrypt-history`; a `v2:` proof in `$keyProof` is sent as the v2 proof when `$keyProofV2` is null |

### `$client->projects`

| Method | Request |
|---|---|
| `list()` | `GET /api/v1/{org}/projects` |
| `get($project)` | `GET /api/v1/{org}/{project}` |
| `create($name, $description, $secretFormat, $storageMode, $encryptionKey, $keyHint, $keyCheck, $keyCheckSalt, $keyCheckIterations)` | `POST /api/v1/{org}/projects` |
| `update($project, $name, $description, $slug)` | `PATCH /api/v1/{org}/{project}`, only the given fields |
| `delete($project)` | `DELETE /api/v1/{org}/{project}` |

`$storageMode` is `'server'` (the default; the server generates the key unless `$encryptionKey` is given) or `'client'`. A client-managed project needs `$keyCheck`, `$keyCheckSalt` and `$keyCheckIterations` (see Encryption).

### `$client->targets`

| Method | Request |
|---|---|
| `list($project)` | `GET /api/v1/{org}/{project}/targets` |
| `get($project, $target)` | `GET /api/v1/{org}/{project}/{target}` |
| `create($project, $name, $description)` | `POST /api/v1/{org}/{project}/targets` |
| `update($project, $target, $name, $description, $slug)` | `PATCH /api/v1/{org}/{project}/{target}`, only the given fields |
| `delete($project, $target)` | `DELETE /api/v1/{org}/{project}/{target}` |

### `$client->environments`

| Method | Request |
|---|---|
| `list($project, $target)` | `GET /api/v1/{org}/{project}/{target}/environments` |
| `get($project, $target, $environment)` | `GET /api/v1/{org}/{project}/{target}/{environment}` |
| `create($project, $target, $name, $status, $description)` | `POST /api/v1/{org}/{project}/{target}/environments` |
| `update($project, $target, $environment, $name, $status, $description, $slug)` | `PATCH /api/v1/{org}/{project}/{target}/{environment}`, only the given fields |
| `delete($project, $target, $environment)` | `DELETE /api/v1/{org}/{project}/{target}/{environment}` |

### `$client->organizations`

Organizations are addressed by ULID. These calls do not use the client's `organization`.

| Method | Request |
|---|---|
| `list()` | `GET /api/v1/organizations` |
| `get($id)` | `GET /api/v1/organizations/{id}` |
| `create($name)` | `POST /api/v1/organizations` |
| `update($id, $name)` | `PATCH /api/v1/organizations/{id}` |
| `delete($id)` | `DELETE /api/v1/organizations/{id}` |

### `$client->apiKeys`

Each call takes the organization ULID; an empty one throws a `ValidationException` before sending.

| Method | Request |
|---|---|
| `list($organization, $page, $perPage)` | `GET /api/v1/organizations/{org}/api-keys`, one page of keys |
| `create($organization, $name, $abilities, $expiresAt)` | `POST /api/v1/organizations/{org}/api-keys`; returns `name`, `token`, `abilities`, `expires_at` |
| `update($organization, $keyId, $name)` | `PUT /api/v1/organizations/{org}/api-keys/{id}` |
| `delete($organization, $keyId)` | `DELETE /api/v1/organizations/{org}/api-keys/{id}` |
| `rotate($organization, $keyId)` | `POST /api/v1/organizations/{org}/api-keys/{id}/rotate`; returns the key's fields plus the new `token` |

`$abilities` lists permission names, or `['*']` for all. `$expiresAt` is a date; without one the key does not expire. The full token is returned only by `create` and `rotate`.

### `$client->user`

| Method | Request |
|---|---|
| `get()` | `GET /api/v1/user`: the authenticated user's fields plus `organizations` (each with `id`, `ulid`, `name`, `role`) |

## Errors

```php
use DotEnv\SDK\Exceptions\ApiException;

try {
    $client->secretVersions->get(42);
} catch (ApiException $e) {
    if ($e->errorCode === ApiException::VERSION_LOCKED) {
        // $e->status === 403, $e->details holds the server's details
    }
}
```

`ApiException` has `errorCode` (the server's machine code, or `api_error`), `getMessage()`, `status` (0 for transport failures) and `details`. `ApiException` has a constant for every code the server sends. Besides the server codes, the client raises:

- `request_failed` when the request could not be sent;
- `invalid_response` when a successful response is not JSON.

- `organization_required` (a `ValidationException` with status 0) when an org-scoped call has no organization.

Subclasses of `ApiException` by status; each keeps the server's machine code in `errorCode`, so `ApiException::` constants still match:

- `UnauthorizedException` (401);
- `PlanLimitExceededException` (402 `plan_limit_exceeded`): `resource` and `upgradeUrl`, each `null` when the server sends none;
- `PaymentOverdueException` (402 `payment_overdue`): `payUrl`, the link to the overdue invoice;
- `ForbiddenException` (any 403): `requiredPermission`, the permission the request needs, or `null` when the server sends none;
- `NotFoundException` (404);
- `ConflictException` (409);
- `ValidationException` (422, or 400 with field errors): `errors`, each field mapped to its list of messages;
- `RateLimitedException` (429 after the retries): `retryAfter`, the server's `Retry-After` in seconds, or `null` when it sends none.

```php
use DotEnv\SDK\Exceptions\ValidationException;

try {
    $client->projects->create('');
} catch (ValidationException $e) {
    $e->errors; // ['name' => ['The name field is required.']]
}
```

## Encryption

`DotEnv\SDK\Encryption` implements the platform's AES-256-GCM helpers with OpenSSL. Ciphertext is `base64(IV[12] + ciphertext + tag[16])`.

Secrets are encrypted and decrypted on the client in both storage modes. The AES key is derived from the project key with PBKDF2, using the `key_check_salt` and `key_check_iterations` of the project's encryption-key descriptor. Only the source of the project key differs: for a server-managed project it is the descriptor's `key`; for a client-managed project it is the key you hold, which the server never sees.

```php
use DotEnv\SDK\Encryption;

$crypto = new Encryption();
$descriptor = $client->encryptionKeys->get('my-project');
$projectKey = $descriptor['key'] ?? $clientKey;   // server-managed: key from the descriptor

$plaintext = $crypto->decryptWithKey($levelContent, $projectKey, $descriptor['key_check_salt'], $descriptor['key_check_iterations']);
$ciphertext = $crypto->encryptWithKey($content, $projectKey, $descriptor['key_check_salt'], $descriptor['key_check_iterations']);
```

`encryptWithKey` and `decryptWithKey` run PBKDF2 on every call. To encrypt or decrypt several values under one key, derive the data key once with `deriveDataKey` and use `encryptWithDataKey` and `decryptWithDataKey`, which accept only a 32-byte key:

```php
$dataKey = $crypto->deriveDataKey($projectKey, $descriptor['key_check_salt'], $descriptor['key_check_iterations']);
$plaintext = $crypto->decryptWithDataKey($levelContent, $dataKey);
$ciphertext = $crypto->encryptWithDataKey($content, $dataKey);
```

A ciphertext that is not valid base64, or is shorter than an IV and a tag, throws `InvalidCiphertextException` (an `InvalidArgumentException`). One that does not open under the key throws `DecryptionException` (a `RuntimeException`). Both are in `DotEnv\SDK\Exceptions`.

A server-managed key whose descriptor has no `key_check_salt` is a legacy key: decrypt its data with `decryptWithLegacyProjectKey($ciphertext, $key)`, which is deprecated and kept only for that data. It fails on data under a key that has a salt.

Writes to a client-managed project send the v2 key proof, which lets the server reject a wrong key without seeing it:

```php
$proof = $crypto->deriveKeyProof($clientKey, $descriptor['key_check_salt'], $descriptor['key_check_iterations']);
$client->secrets->store('my-project', $ciphertext, keyProofV2: $proof);
```

`verifyKeyProof($key, $salt, $iterations, $proof)` checks a key against a stored v2 proof; a proof in any other format never matches.

Deprecated, kept for compatibility: `encryptWithProjectKey` and `decryptWithProjectKey` (use `encryptWithKey` and `decryptWithKey`), `deriveLegacyKeyProof` (the server no longer accepts that format; use `deriveKeyProof`) and `deriveKeyProofs`, which returns the v2 proof in `v2` and an empty `legacy`.

To create a client-managed project, `generateKeyProof($clientKey)` returns a random `salt`, its v2 `proof` and the `iterations`:

```php
$setup = $crypto->generateKeyProof($clientKey);
$client->projects->create(
    'my-project',
    storageMode: 'client',
    keyCheck: $setup['proof'],
    keyCheckSalt: $setup['salt'],
    keyCheckIterations: $setup['iterations'],
);
```

To rotate a client-managed key, re-encrypt every current secret of the project under the new key and send the new key's proof. The rotation switches the whole project to the new key, so read every level: the project, each target and each environment. The server refuses a set that leaves out any of the project's secrets with a `ValidationException` on `secrets` and changes nothing; older servers rotated only the secrets sent and left the rest encrypted under the old key. Keep the old key until the rotation (and, with `'re_encrypt'`, the history move through `pendingReencrypt` and `submitReencrypted`) has finished. Each level's secret `id` comes from `secrets->get()`; older servers do not send it, and the example then stops.

```php
$project = 'my-project';
$descriptor = $client->encryptionKeys->get($project);
$oldKey = $crypto->deriveDataKey($oldClientKey, $descriptor['key_check_salt'], $descriptor['key_check_iterations']);
$setup = $crypto->generateKeyProof($newClientKey);
$newKey = $crypto->deriveDataKey($newClientKey, $setup['salt'], $setup['iterations']);

$reads = [[$project]];
foreach ($client->targets->list($project) as $target) {
    $reads[] = [$project, $target['slug']];
    foreach ($client->environments->list($project, $target['slug']) as $environment) {
        $reads[] = [$project, $target['slug'], $environment['slug']];
    }
}

$reencrypted = [];
foreach ($reads as $read) {
    foreach ($client->secrets->get(...$read)['data']['attributes']['levels'] ?? [] as $level) {
        if (($level['content'] ?? '') === '') {
            continue;
        }
        if (! isset($level['id'])) {
            throw new RuntimeException('The server does not return secret ids; rotation is not possible yet.');
        }
        $plaintext = $crypto->decryptWithDataKey($level['content'], $oldKey);
        $reencrypted[$level['id']] = ['id' => $level['id'], 'content' => $crypto->encryptWithDataKey($plaintext, $newKey)];
    }
}

$client->encryptionKeys->rotateClientKeys($project, array_values($reencrypted), $setup['proof'], $setup['salt'], $setup['iterations'], 're_encrypt');
```

## Development

```bash
composer install
composer test          # PHPUnit
composer analyze       # PHPStan, level max
composer format-check  # php-cs-fixer
composer audit
```

CI runs these on PHP 8.3, 8.4, 8.5 and 8.6.

## License

MIT
