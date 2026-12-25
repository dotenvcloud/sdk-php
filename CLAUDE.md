# DotEnv PHP SDK - Development Context

PHP client for the DotEnv API plus the platform's client-side encryption helpers. It speaks the same contract as the Go SDK and the CLI. README.md documents the public API.

## Tech Stack

- PHP 8.3+ (`config.platform.php` is 8.3.0, so the lock installs on the oldest supported version)
- HTTP: Guzzle 7 with `http_errors` disabled
- Crypto: OpenSSL (AES-256-GCM) and `hash_pbkdf2` / `hash_hmac`
- Tests: PHPUnit 10 with Guzzle's MockHandler; static analysis: PHPStan at level max; style: php-cs-fixer

## Project Structure

```
src/
├── Client.php              # Client: Guzzle client, request(), organizationPath(), User-Agent
├── Encryption.php          # PBKDF2 data key, AES-256-GCM, key proofs, generateKeyProof
├── Exceptions/             # ApiException (codes, fromResponse) and one subclass per typed error
├── Resources/
│   ├── Secrets.php         # get, retrieve, store, delete
│   ├── SecretVersions.php  # list, get, restore, delete, purgeHistory
│   ├── EncryptionKeys.php  # get, history, rotate, rotateClientKeys, pendingReencrypt, submitReencrypted
│   ├── Projects.php        # list, get, create, update, delete
│   ├── Targets.php         # list, get, create, update, delete
│   ├── Environments.php    # list, get, create, update, delete
│   ├── Organizations.php   # list, get, create, update, delete
│   ├── ApiKeys.php         # list, create, update, delete, rotate
│   └── User.php            # get
└── Support/
    ├── Json.php            # Narrows decoded JSON to typed arrays; flattens JSON:API resources
    ├── Level.php           # project/target/environment request fields
    └── RetryPolicy.php     # Retry rules, backoff, Retry-After parsing
tests/
├── FakesApi.php            # MockHandler client that records the requests sent
└── fixtures/               # Shared cross-SDK vectors (key-proof-v2-vectors.json)
```

## Conventions

- Resources call `$client->request($method, $uri, $body)`. Org-scoped paths come from `$client->organizationPath()`, which rejects an empty organization before any request.
- `request` throws `ApiException` (or the subclass for its status) for every failure: the server's `{error, message, details}` envelope or Laravel's `{message, errors}`, `request_failed` for transport errors, `invalid_response` for a 2xx body that is not JSON.
- Decoded JSON goes through `Support\Json` so return types hold under PHPStan level max.
- Tests inject a Guzzle client built on `MockHandler`; no test talks to the network.
- Encryption must match the Go SDK, the JS SDK and the web app byte for byte. Changes to `Encryption.php` need the shared vectors in `tests/fixtures` to keep passing.

## Commands

```bash
composer install
composer test
composer analyze
composer format-check
composer audit
```

CI (`.github/workflows/ci.yml`) runs all of these on PHP 8.3, 8.4, 8.5 and 8.6. The format check runs on 8.5 only.

## Security

- Never log or expose the API key or client keys.
- The server never receives client-managed key material: encrypt before `secrets->store`, and send only key proofs.
