<?php

declare(strict_types=1);

namespace DotEnv\SDK\Support;

/**
 * A 429 is retried for any method; 500/502/503/504 and network errors only for
 * idempotent methods, so a POST or PATCH is never sent twice.
 */
final class RetryPolicy
{
    private const IDEMPOTENT_METHODS = ['GET', 'HEAD', 'OPTIONS', 'PUT', 'DELETE'];

    private const SERVER_ERROR_STATUSES = [500, 502, 503, 504];

    private const MAX_DELAY_MS = 30000;

    public static function retriesStatus(string $method, int $status): bool
    {
        return $status === 429
            || (self::isIdempotent($method) && in_array($status, self::SERVER_ERROR_STATUSES, true));
    }

    public static function retriesNetworkError(string $method): bool
    {
        return self::isIdempotent($method);
    }

    public static function delayMs(int $attempt, string $retryAfter): int
    {
        $base = 1000 * 2 ** $attempt;
        $backoff = min($base + random_int(0, intdiv($base, 4)), self::MAX_DELAY_MS);
        $ms = self::retryAfterMs($retryAfter);

        return $ms === null ? $backoff : min($ms, self::MAX_DELAY_MS);
    }

    public static function retryAfterSeconds(string $retryAfter): ?int
    {
        $ms = self::retryAfterMs($retryAfter);

        return $ms === null ? null : intdiv($ms + 999, 1000);
    }

    private static function retryAfterMs(string $retryAfter): ?int
    {
        $retryAfter = trim($retryAfter);

        if (is_numeric($retryAfter)) {
            $ms = (int) ((float) $retryAfter * 1000);
        } elseif ($retryAfter !== '' && ($at = strtotime($retryAfter)) !== false) {
            $ms = ($at - time()) * 1000;
        } else {
            return null;
        }

        return max(0, $ms);
    }

    private static function isIdempotent(string $method): bool
    {
        return in_array(strtoupper($method), self::IDEMPOTENT_METHODS, true);
    }
}
