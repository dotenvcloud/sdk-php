<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

/**
 * The requested resource does not exist (404).
 */
final class NotFoundException extends ApiException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(string $errorCode, string $message, array $details = [])
    {
        parent::__construct($errorCode, $message, 404, $details);
    }
}
