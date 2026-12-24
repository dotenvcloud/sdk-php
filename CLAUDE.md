# DotEnv PHP SDK - Development Context

This is the official PHP SDK for DotEnv, extracted from the Laravel application to provide standalone access to the DotEnv API.

## Overview

The DotEnv PHP SDK provides:
- Simple, fluent API for accessing secrets
- Client-side encryption support
- Format validation and parsing
- Easy integration with any PHP application

## Extraction from Laravel App

### Files to Extract and Transform

1. **Encryption Service**
   - FROM: `apps/web/app/Services/EncryptionService.php`
   - TO: `src/Encryption/Encryptor.php`
   - Remove Laravel dependencies
   - Make standalone class

2. **Format Validators**
   - FROM: `apps/web/app/Services/Validators/*FormatValidator.php`
   - TO: `src/Formats/*Format.php`
   - Create format interfaces
   - Remove Laravel validation dependency

3. **API Response Handling**
   - FROM: `apps/web/app/Actions/Api/FormatApiResponseAction.php`
   - TO: `src/Http/ResponseParser.php`
   - Simplify for SDK use

### DO NOT Extract
- Eloquent models (create DTOs instead)
- Laravel-specific actions
- Database logic
- Queue jobs

## Project Structure

```
packages/sdk-php/
├── src/
│   ├── Client.php                 # Main SDK client
│   ├── DotEnvServiceProvider.php  # Laravel service provider
│   ├── Contracts/                 # Interfaces
│   │   ├── EncryptorInterface.php
│   │   ├── FormatInterface.php
│   │   └── HttpClientInterface.php
│   ├── Encryption/
│   │   ├── Encryptor.php         # AES-256-GCM encryption
│   │   └── KeyManager.php        # Key handling
│   ├── Exceptions/
│   │   ├── ApiException.php
│   │   ├── EncryptionException.php
│   │   └── ValidationException.php
│   ├── Formats/
│   │   ├── EnvFormat.php         # .env format handler
│   │   ├── JsonFormat.php        # JSON format handler
│   │   └── YamlFormat.php        # YAML format handler
│   ├── Http/
│   │   ├── Client.php            # HTTP client wrapper
│   │   ├── Response.php          # Response wrapper
│   │   └── ResponseParser.php    # Parse API responses
│   ├── Managers/
│   │   ├── SecretManager.php     # Secret operations
│   │   ├── ProjectManager.php    # Project operations
│   │   └── OrganizationManager.php
│   └── Resources/                # DTOs
│       ├── Secret.php
│       ├── Project.php
│       ├── Target.php
│       ├── Environment.php
│       └── Organization.php
├── tests/
├── composer.json
└── README.md
```

## Installation

```bash
composer require dotenv/sdk-php
```

## Basic Usage

```php
use DotEnv\SDK\Client;

// Initialize client
$client = new Client('your-api-key');

// Pull secrets
$secrets = $client->secrets()
    ->pull('myapp', 'production', 'web');

// With client-side encryption
$client->setClientEncryptionKey('your-encryption-key');
$secrets = $client->secrets()
    ->pull('myapp', 'production', 'web');

// Push secrets
$client->secrets()->push('myapp', 'staging', 'api', [
    'DATABASE_URL' => 'postgres://...',
    'REDIS_URL' => 'redis://...'
]);
```

## API Reference

### Client Class

```php
class Client
{
    public function __construct(
        string $apiKey,
        array $options = []
    );
    
    public function setClientEncryptionKey(string $key): self;
    public function setOrganization(string $organization): self;
    public function secrets(): SecretManager;
    public function projects(): ProjectManager;
    public function organizations(): OrganizationManager;
}
```

### SecretManager

```php
class SecretManager
{
    public function pull(
        string $project,
        ?string $target = null,
        ?string $environment = null,
        array $options = []
    ): array;
    
    public function push(
        string $project,
        ?string $target,
        ?string $environment,
        array $secrets
    ): bool;
    
    public function list(
        string $project,
        ?string $target = null,
        ?string $environment = null
    ): array;
}
```

### Resources (DTOs)

```php
class Secret
{
    public function __construct(
        public readonly string $key,
        public readonly string $value,
        public readonly bool $encrypted = false,
        public readonly ?array $metadata = null
    );
    
    public function decrypt(string $key): string;
    public function toArray(): array;
}
```

## Encryption Implementation

### Encryptor Class

```php
namespace DotEnv\SDK\Encryption;

class Encryptor implements EncryptorInterface
{
    public function encrypt(string $data, string $key): string
    {
        $key = $this->validateKey($key);
        $iv = random_bytes(12); // 12 bytes for GCM
        $tag = '';
        
        $encrypted = openssl_encrypt(
            $data,
            'aes-256-gcm',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );
        
        return base64_encode($iv . $encrypted . $tag);
    }
    
    public function decrypt(string $encryptedData, string $key): string
    {
        // Implementation matching Laravel app
    }
}
```

## Format Support

### Environment Files (.env)

```php
$envFormat = new EnvFormat();
$parsed = $envFormat->parse($content);
$validated = $envFormat->validate($content);
$formatted = $envFormat->format($secrets);
```

### JSON Format

```php
$jsonFormat = new JsonFormat();
$parsed = $jsonFormat->parse($content);
$formatted = $jsonFormat->format($secrets, JSON_PRETTY_PRINT);
```

## Laravel Integration

### Service Provider

```php
// config/app.php
'providers' => [
    DotEnv\SDK\DotEnvServiceProvider::class,
],

// .env
DOTENV_API_KEY=your-api-key
DOTENV_CLIENT_KEY=your-client-key
```

### Facade Usage

```php
use DotEnv\SDK\Facades\DotEnv;

$secrets = DotEnv::pull('myapp/production/web');
```

## Error Handling

```php
use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Exceptions\EncryptionException;

try {
    $secrets = $client->secrets()->pull('myapp');
} catch (ApiException $e) {
    // Handle API errors (401, 403, 404, etc.)
    echo "API Error: " . $e->getMessage();
    echo "Status Code: " . $e->getStatusCode();
} catch (EncryptionException $e) {
    // Handle encryption/decryption errors
    echo "Encryption Error: " . $e->getMessage();
}
```

## Configuration Options

```php
$client = new Client('api-key', [
    'base_url' => 'https://api.dotenv.cloud',
    'timeout' => 30,
    'retry' => 3,
    'headers' => [
        'X-Custom-Header' => 'value'
    ],
    'guzzle' => [
        // Additional Guzzle options
    ]
]);
```

## Testing

### Unit Tests

```bash
composer test
```

### Integration Tests

```bash
composer test:integration
```

### Test Environment

```php
// tests/TestCase.php
use DotEnv\SDK\Client;
use GuzzleHttp\Handler\MockHandler;

class TestCase extends PHPUnit\Framework\TestCase
{
    protected function mockClient(): Client
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'data' => ['secrets' => []]
            ]))
        ]);
        
        return new Client('test-key', [
            'handler' => $mock
        ]);
    }
}
```

## Development Guidelines

### Code Style
- PSR-12 coding standard
- Type declarations for all methods
- Comprehensive PHPDoc blocks
- Meaningful variable names

### Dependencies
- PHP 8.3+ (minimum)
- guzzlehttp/guzzle ^7.0
- ext-openssl
- ext-json

### Compatibility
- Framework agnostic
- PSR-7 HTTP messages
- PSR-3 logging
- PSR-4 autoloading

## Migration from Laravel App

### Step 1: Extract Core Logic
```bash
# Copy files from Laravel app
cp apps/web/app/Services/EncryptionService.php src/Encryption/Encryptor.php
```

### Step 2: Remove Laravel Dependencies
```php
// Before (Laravel)
use Illuminate\Support\Facades\Log;
Log::error('Encryption failed');

// After (SDK)
if ($this->logger) {
    $this->logger->error('Encryption failed');
}
```

### Step 3: Create DTOs
```php
// Instead of Eloquent models
class Secret
{
    public function __construct(
        public readonly string $key,
        public readonly string $value
    ) {}
}
```

### Step 4: Update Laravel App
```php
// composer.json
"require": {
    "dotenv/sdk-php": "^1.0"
}

// Use SDK instead of internal services
use DotEnv\SDK\Client;
$client = new Client(config('dotenv.api_key'));
```

## Security Considerations

### API Key Storage
- Never commit API keys
- Use environment variables
- Support key rotation

### Encryption Keys
- Validate key length (32 bytes)
- Secure key generation
- Clear keys from memory

### Network Security
- Verify SSL certificates
- No insecure connections
- Respect proxy settings

## Common Issues

### Issue: Class not found
```bash
composer dump-autoload
```

### Issue: Encryption fails
```php
// Check OpenSSL extension
if (!extension_loaded('openssl')) {
    throw new \RuntimeException('OpenSSL extension required');
}
```

### Issue: API timeout
```php
$client = new Client('key', ['timeout' => 60]);
```

## Future Enhancements
- Async/concurrent requests
- Caching layer
- Webhook support
- Batch operations
- Stream large secrets