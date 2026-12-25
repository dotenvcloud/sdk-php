<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\RetryPolicy;
use RuntimeException;

/**
 * Wraps an API error response ({error, message, details}). The machine codes
 * mirror the Go SDK's sentinel map.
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

    public const ORGANIZATION_REQUIRED = 'organization_required';

    public const INVALID_PATH_SEGMENT = 'invalid_path_segment';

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
    public static function fromResponse(int $status, array $body, string $retryAfter = ''): self
    {
        $code = Json::string($body['error'] ?? null, 'api_error');
        $message = Json::string($body['message'] ?? null, 'API request failed');
        $details = Json::object($body['details'] ?? null);
        $errors = self::fieldErrors($body['errors'] ?? null);

        return match (true) {
            $status === 401 => new UnauthorizedException($code, $message, $details),
            $status === 402 && $code === self::PLAN_LIMIT_EXCEEDED => new PlanLimitExceededException(
                $message,
                self::optionalString($body, 'resource'),
                self::optionalString($body, 'upgrade_url'),
            ),
            $status === 402 && $code === self::PAYMENT_OVERDUE => new PaymentOverdueException($message, self::optionalString($body, 'pay_url')),
            $status === 403 => new ForbiddenException($code, $message, $details, self::optionalString($body, 'required_permission')),
            $status === 404 => new NotFoundException($code, $message, $details),
            $status === 409 => new ConflictException($code, $message, $details),
            $status === 422 || ($status === 400 && $errors !== []) => new ValidationException($code, $message, $status, $details, $errors),
            $status === 429 => new RateLimitedException($code, $message, $details, RetryPolicy::retryAfterSeconds($retryAfter)),
            default => new self($code, $message, $status, $details),
        };
    }

    /**
     * Laravel sends each field's messages as a list; a single string is accepted too.
     *
     * @return array<string, list<string>>
     */
    private static function fieldErrors(mixed $errors): array
    {
        $fields = [];
        foreach (Json::object($errors) as $field => $messages) {
            $list = array_values(array_filter(is_array($messages) ? $messages : [$messages], is_string(...)));
            if ($list !== []) {
                $fields[$field] = $list;
            }
        }

        return $fields;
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
