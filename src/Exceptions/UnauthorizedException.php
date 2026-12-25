<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

/**
 * The API key or token was rejected (401).
 */
final class UnauthorizedException extends ApiException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(string $errorCode, string $message, array $details = [])
    {
        parent::__construct($errorCode, $message, 401, $details);
    }
}
