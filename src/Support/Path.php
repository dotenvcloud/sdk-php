<?php

declare(strict_types=1);

namespace DotEnv\SDK\Support;

use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Exceptions\ValidationException;

/**
 * Builds URL paths from caller-supplied names, refusing any value that could
 * address a different route.
 */
final class Path
{
    /**
     * Each named argument becomes one encoded segment: Path::of(project: 'app') is "/app".
     */
    public static function of(string ...$segments): string
    {
        $path = '';
        foreach ($segments as $field => $value) {
            if ($value === '' || $value === '.' || $value === '..' || strpbrk($value, '/\\?#%') !== false) {
                throw self::invalid((string) $field, "{$field} must be a non-empty name without / \\ ? # or %");
            }
            $path .= '/'.rawurlencode($value);
        }

        return $path;
    }

    public static function id(int|string $value, string $field): string
    {
        if (is_int($value) ? $value < 1 : preg_match('/^[1-9][0-9]*$/', $value) !== 1) {
            throw self::invalid($field, "{$field} must be a positive integer");
        }

        return '/'.$value;
    }

    private static function invalid(string $field, string $message): ValidationException
    {
        return new ValidationException(ApiException::INVALID_PATH_SEGMENT, $message, 0, [], [$field => [$message]]);
    }
}
