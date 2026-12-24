# DotEnv PHP SDK

PHP client for the [DotEnv](https://dotenv.cloud) API, with the platform's client-side encryption helpers. Requires PHP 8.3+ with `ext-json` and `ext-openssl`.

The package is not published to Packagist yet. Install it from this repository with a Composer `vcs` repository entry, or from a local checkout with a `path` entry.

## Client

```php
use DotEnv\SDK\Client;

$client = new Client(
    apiKey: getenv('DOTENV_API_KEY'),
    organization: '01J...',              // organization ULID
    // baseUrl: 'https://api.dotenv.cloud',
    // timeout: 30.0,                    // seconds, for the default HTTP client
);
```

A preconfigured `GuzzleHttp\Client` can be passed as `http:`. It must set `http_errors => false`.

Every call returns the decoded JSON (or `void`/`int` as noted) and throws `ApiException` on failure.

## Resources

### `$client->secrets`

| Method | Request |
|---|---|
| `store($project, $content, $target, $environment, $keyProof, $noBackup, $keyProofV2)` | `POST /api/v1/{org}/secrets/store` |
| `delete($project, $target, $environment, $noBackup)` | `POST /api/v1/{org}/secrets/delete` |

`$content` is the level's content as stored. For client-managed projects, encrypt it first (see Encryption) and pass the key proofs.

### `$client->secretVersions`

| Method | Request |
|---|---|
| `list($project, $target, $environment, $page = 1, $perPage = 25)` | `POST /api/v1/{org}/secrets/versions` |
| `get($versionId)` | `GET /api/v1/{org}/secrets/versions/{id}` |
| `restore($versionId, $content, $keyProof, $keyProofV2)` | `POST /api/v1/{org}/secrets/versions/{id}/restore` |
| `delete($versionId)` | `DELETE /api/v1/{org}/secrets/versions/{id}` |
| `purgeHistory($project, $target, $environment, $scope = 'level')` | `POST /api/v1/{org}/secrets/versions/purge`, returns the number purged |

### `$client->encryptionKeys`

| Method | Request |
|---|---|
| `history($project)` | `GET /api/v1/{org}/{project}/encryption-key/history` |
| `rotate($project, $historyPolicy)` | `POST /api/v1/{org}/{project}/encryption-key/rotate` (`'keep'` or `'re_encrypt'`) |
| `pendingReencrypt($project, $limit = 50)` | `POST /api/v1/{org}/{project}/secrets/re-encrypt-history/pending` |
| `submitReencrypted($project, $versions, $keyProof, $keyProofV2)` | `POST /api/v1/{org}/{project}/secrets/re-encrypt-history` |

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

`ApiException` has `errorCode` (the server's machine code, or `api_error`), `getMessage()`, `status` (0 for transport failures) and `details`. Besides the server codes, the client raises:

- `request_failed` when the request could not be sent;
- `invalid_response` when a successful response is not JSON.

## Encryption

`DotEnv\SDK\Encryption` implements the platform's AES-256-GCM helpers with OpenSSL. Ciphertext is `base64(IV[12] + ciphertext + tag[16])`.

```php
use DotEnv\SDK\Encryption;

$crypto = new Encryption();
$dataKey = $crypto->deriveDataKey($clientKey, $saltB64, $iterations);
$ciphertext = $crypto->encryptWithDataKey($content, $dataKey);
$plaintext = $crypto->decryptWithDataKey($ciphertext, $dataKey);

$proofs = $crypto->deriveKeyProofs($clientKey, $saltB64, $iterations);
$client->secrets->store('my-project', $ciphertext, keyProof: $proofs['legacy'], keyProofV2: $proofs['v2']);
```

The salt and iteration count come from the project's encryption-key descriptor.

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
