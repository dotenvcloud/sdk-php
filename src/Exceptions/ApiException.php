<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

use RuntimeException;

/**
 * Wraps an API error response (the F-19 envelope: {error, message, details}).
 * The machine codes mirror the Go SDK's sentinel map.
 */
class ApiException extends RuntimeException
{
    public const CLIENT_MANAGED_ENCRYPTION = 'client_managed_encryption';

    public const INVALID_PARAMETER_COMBINATION = 'invalid_parameter_combination';

    public const NO_ACTIVE_ENCRYPTION_KEY = 'no_active_encryption_key';

    public const KEY_PROOF_MISMATCH = 'key_proof_mismatch';

    public const KEY_PROOF_REQUIRED = 'key_proof_required';

    public const KEY_PROOF_CLIENT_OUTDATED = 'key_proof_client_outdated';

    public const KEY_VERSION_CONFLICT = 'key_version_conflict';

    public const CONTENT_REQUIRED_FOR_OLD_KEY = 'content_required_for_old_key';

    public const VERSION_PROTECTED = 'version_protected';

    /** Version is outside the organization plan's history retention window. */
    public const VERSION_LOCKED = 'version_locked';

    public const NOT_FOUND = 'not_found';

    public const REQUEST_FAILED = 'request_failed';

    public const INVALID_RESPONSE = 'invalid_response';

    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $status = 0,
        public readonly array $details = [],
    ) {
        parent::__construct($message !== '' ? $message : $errorCode);
    }
}
