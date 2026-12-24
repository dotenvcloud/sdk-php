<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

/**
 * Any 403; requiredPermission names the missing permission when the server sends it.
 */
final class ForbiddenException extends ApiException
{
    /**
     * @param  array<string, mixed>  $details
     */
    public function __construct(
        string $errorCode,
        string $message,
        array $details = [],
        public readonly ?string $requiredPermission = null,
    ) {
        parent::__construct($errorCode, $message, 403, $details);
    }
}
