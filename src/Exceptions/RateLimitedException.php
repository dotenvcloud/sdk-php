<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

/**
 * Still rate limited after the client's retries (429); retryAfter is the server's
 * Retry-After in seconds, or null when it sends none.
 */
final class RateLimitedException extends ApiException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        string $errorCode,
        string $message,
        array $details = [],
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct($errorCode, $message, 429, $details);
    }
}
