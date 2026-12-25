<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

/**
 * The request was rejected as invalid (422, or 400 with field errors); errors maps
 * each field to its messages.
 */
final class ValidationException extends ApiException
{
    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(
        string $errorCode,
        string $message,
        int $status = 422,
        array $details = [],
        public readonly array $errors = [],
    ) {
        parent::__construct($errorCode, $message, $status, $details);
    }
}
