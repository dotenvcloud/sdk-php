<?php

declare(strict_types=1);

namespace DotEnv\SDK\Support;

/**
 * A 429 is retried for any method; 502/503/504 and network errors only for
 * GET and HEAD, so a write is never sent twice.
 */
final class RetryPolicy
{
    private const SAFE_METHODS = ['GET', 'HEAD'];

    private const UNAVAILABLE_STATUSES = [502, 503, 504];

    private const MAX_DELAY_MS = 30000;

    public static function retriesStatus(string $method, int $status): bool
    {
        return $status === 429
            || (self::isSafe($method) && in_array($status, self::UNAVAILABLE_STATUSES, true));
    }

    public static function retriesNetworkError(string $method): bool
    {
        return self::isSafe($method);
    }

    public static function delayMs(int $attempt, string $retryAfter): int
    {
        $backoff = 500 * 2 ** $attempt;
        $retryAfter = trim($retryAfter);

        if (is_numeric($retryAfter)) {
            $ms = (int) ((float) $retryAfter * 1000);
        } elseif ($retryAfter !== '' && ($at = strtotime($retryAfter)) !== false) {
            $ms = ($at - time()) * 1000;
        } else {
            return $backoff;
        }

        return max(0, min($ms, self::MAX_DELAY_MS));
    }

    private static function isSafe(string $method): bool
    {
        return in_array(strtoupper($method), self::SAFE_METHODS, true);
    }
}
