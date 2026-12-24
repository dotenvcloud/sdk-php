# CRITICAL DEVELOPMENT REMINDERS - PHP SDK

<critical>
- NEVER make assumptions about how ANY code works. If you haven't read the actual code in THIS codebase, you don't know how it works. Period.
</critical>

## PHP Standards
- **PSR-12**: Coding style standard
- **PSR-4**: Autoloading standard
- PHP 8.3+ features and type declarations
- Composer package structure compliance

## SDK Design Principles
- Simple, intuitive API interface to apps/web endpoints
- Method chaining where appropriate
- Clear exception handling with specific exception types
- Comprehensive PHPDoc blocks

## API Client Requirements
- HTTP client abstraction (Guzzle/PSR-18)
- Automatic retry with exponential backoff
- Request/response logging (without sensitive data)
- Bearer token authentication

## Encryption Consistency
- Client-side encryption: AES-256-GCM
- 32-byte keys, 12-byte IV, base64(IV + ciphertext + tag)
- Compatible with CLI and other SDKs
- Encryption utilities in dedicated namespace