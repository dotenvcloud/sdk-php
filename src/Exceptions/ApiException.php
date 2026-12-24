<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

use DotEnv\SDK\Support\Json;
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

    public const PLAN_LIMIT_EXCEEDED = 'plan_limit_exceeded';

    public const PAYMENT_OVERDUE = 'payment_overdue';

    public const INSUFFICIENT_PERMISSIONS = 'insufficient_permissions';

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

    /**
     * @param  array<string, mixed>  $body
     */
    public static function fromResponse(int $status, array $body): self
    {
        $code = Json::string($body['error'] ?? null, 'api_error');
        $message = Json::string($body['message'] ?? null, 'API request failed');

        return match (true) {
            $status === 402 && $code === self::PLAN_LIMIT_EXCEEDED => new PlanLimitExceededException(
                $message,
                self::optionalString($body, 'resource'),
                self::optionalString($body, 'upgrade_url'),
            ),
            $status === 402 && $code === self::PAYMENT_OVERDUE => new PaymentOverdueException($message, self::optionalString($body, 'pay_url')),
            $status === 403 => new ForbiddenException(
                $code,
                $message,
                Json::object($body['details'] ?? null),
                self::optionalString($body, 'required_permission'),
            ),
            default => new self($code, $message, $status, Json::object($body['details'] ?? null)),
        };
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private static function optionalString(array $body, string $key): ?string
    {
        $value = $body[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
