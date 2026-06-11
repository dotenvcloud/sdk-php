<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

use RuntimeException;

/**
 * Wraps an API error response (the F-19 envelope: {error, message, details}).
 */
class ApiException extends RuntimeException
{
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
