<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

use DotEnv\SDK\Support\Json;
use DotEnv\SDK\Support\RetryPolicy;
use RuntimeException;

/**
 * Wraps an API error response ({error, message, details}). The constants name
 * every code the API sends.
 */
class ApiException extends RuntimeException
{
    public const ALREADY_CANCELLING = 'already_cancelling';

    public const APP_DISABLED = 'app_disabled';

    public const CANCELLATION_FAILED = 'cancellation_failed';

    public const CARDS_NOT_SUPPORTED = 'cards_not_supported';

    public const CLIENT_MANAGED = 'client_managed';

    public const CONNECTION_GONE = 'connection_gone';

    public const CONNECTION_KEY = 'connection_key';

    public const CONTENT_REQUIRED_FOR_OLD_KEY = 'content_required_for_old_key';

    public const ENVIRONMENT_DELETE_FAILED = 'environment_delete_failed';

    public const ENVIRONMENT_UPDATE_FAILED = 'environment_update_failed';

    public const FUNDING_FAILED = 'funding_failed';

    public const INSUFFICIENT_PERMISSIONS = 'insufficient_permissions';

    public const INTERNAL_ERROR = 'internal_error';

    public const INVALID_AUTHENTICATION = 'invalid_authentication';

    public const INVALID_PARAMETER_COMBINATION = 'invalid_parameter_combination';

    public const INVALID_TOKEN = 'invalid_token';

    public const INVOICE_NOT_PAYABLE = 'invoice_not_payable';

    public const KEY_PROOF_CLIENT_OUTDATED = 'key_proof_client_outdated';

    public const KEY_PROOF_MISMATCH = 'key_proof_mismatch';

    public const KEY_PROOF_REQUIRED = 'key_proof_required';

    public const KEY_ROTATION_FAILED = 'key_rotation_failed';

    public const LEGACY_ROUTE_SUNSET = 'legacy_route_sunset';

    public const LIMIT_EXCEEDED = 'limit_exceeded';

    public const METHOD_NOT_ALLOWED = 'method_not_allowed';

    public const NO_ACTIVE_ENCRYPTION_KEY = 'no_active_encryption_key';

    public const NO_ACTIVE_SUBSCRIPTION = 'no_active_subscription';

    public const NO_AUTHENTICATED_USER = 'no_authenticated_user';

    public const NO_PENDING_CHANGE = 'no_pending_change';

    public const NOT_CANCELLING = 'not_cancelling';

    public const NOT_FLAT = 'not_flat';

    public const NOT_FOUND = 'not_found';

    public const NOTE_NOT_ADDED = 'note_not_added';

    public const ORGANIZATION_CANCELLED = 'organization_cancelled';

    public const ORGANIZATION_LOCKED = 'organization_locked';

    public const ORGANIZATION_NOT_FOUND = 'organization_not_found';

    public const ORGANIZATION_SUSPENDED = 'organization_suspended';

    public const PAYMENT_METHOD_NOT_FOUND = 'payment_method_not_found';

    public const PAYMENT_METHOD_REJECTED = 'payment_method_rejected';

    public const PAYMENT_OVERDUE = 'payment_overdue';

    public const PAYMENT_REQUIRED = 'payment_required';

    public const PDF_UNAVAILABLE = 'pdf_unavailable';

    public const PLAN_CHANGE_NOT_ALLOWED = 'plan_change_not_allowed';

    public const PLAN_LIMIT_EXCEEDED = 'plan_limit_exceeded';

    public const PROJECT_CREATE_FAILED = 'project_create_failed';

    public const PROJECT_DELETE_FAILED = 'project_delete_failed';

    public const PROJECT_UPDATE_FAILED = 'project_update_failed';

    public const RATE_LIMIT_EXCEEDED = 'rate_limit_exceeded';

    public const RATE_LIMITED = 'rate_limited';

    public const ROTATION_IN_PROGRESS = 'rotation_in_progress';

    public const TARGET_DELETE_FAILED = 'target_delete_failed';

    public const TARGET_UPDATE_FAILED = 'target_update_failed';

    public const TOKEN_CREATOR_NOT_FOUND = 'token_creator_not_found';

    public const TOKEN_NOT_IN_ORGANIZATION = 'token_not_in_organization';

    public const TWO_FACTOR_REQUIRED = 'two_factor_required';

    public const UNAUTHENTICATED = 'unauthenticated';

    public const UNKNOWN_ERROR = 'unknown_error';

    public const UNSUPPORTED_API_VERSION = 'unsupported_api_version';

    public const USER_NOT_IN_ORGANIZATION = 'user_not_in_organization';

    public const VALIDATION_FAILED = 'validation_failed';

    /** Version is outside the organization plan's history retention window. */
    public const VERSION_LOCKED = 'version_locked';

    public const VERSION_PROTECTED = 'version_protected';

    public const REQUEST_FAILED = 'request_failed';

    public const INVALID_RESPONSE = 'invalid_response';

    public const ORGANIZATION_REQUIRED = 'organization_required';

    public const INVALID_PATH_SEGMENT = 'invalid_path_segment';

    /** @deprecated The API no longer sends this code. */
    public const CLIENT_MANAGED_ENCRYPTION = 'client_managed_encryption';

    /** @deprecated The API no longer sends this code. */
    public const KEY_VERSION_CONFLICT = 'key_version_conflict';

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
