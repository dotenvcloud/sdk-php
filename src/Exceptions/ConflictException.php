<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

/**
 * The request conflicts with the resource's current state (409).
 */
final class ConflictException extends ApiException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(string $errorCode, string $message, array $details = [])
    {
        parent::__construct($errorCode, $message, 409, $details);
    }
}
