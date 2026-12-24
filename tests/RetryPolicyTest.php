<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Support\RetryPolicy;
use PHPUnit\Framework\TestCase;

final class RetryPolicyTest extends TestCase
{
    public function test_rate_limited_requests_are_retried_for_any_method(): void
    {
        $this->assertTrue(RetryPolicy::retriesStatus('POST', 429));
        $this->assertTrue(RetryPolicy::retriesStatus('GET', 429));
    }

    public function test_server_errors_are_retried_only_for_idempotent_methods(): void
    {
        foreach (['GET', 'head', 'OPTIONS', 'PUT', 'DELETE'] as $method) {
            foreach ([500, 502, 503, 504] as $status) {
                $this->assertTrue(RetryPolicy::retriesStatus($method, $status), "{$method} {$status}");
            }
        }
        $this->assertFalse(RetryPolicy::retriesStatus('POST', 503));
        $this->assertFalse(RetryPolicy::retriesStatus('PATCH', 500));
        $this->assertFalse(RetryPolicy::retriesStatus('GET', 501));
    }

    public function test_network_errors_are_retried_only_for_idempotent_methods(): void
    {
        foreach (['GET', 'HEAD', 'OPTIONS', 'PUT', 'DELETE'] as $method) {
            $this->assertTrue(RetryPolicy::retriesNetworkError($method), $method);
        }
        $this->assertFalse(RetryPolicy::retriesNetworkError('POST'));
        $this->assertFalse(RetryPolicy::retriesNetworkError('PATCH'));
    }

    public function test_retry_after_seconds_are_capped_at_thirty_seconds(): void
    {
        $this->assertSame(2000, RetryPolicy::delayMs(0, '2'));
        $this->assertSame(30000, RetryPolicy::delayMs(0, '86400'));
        $this->assertSame(0, RetryPolicy::delayMs(0, '-5'));
    }

    public function test_retry_after_date_in_the_past_waits_nothing(): void
    {
        $this->assertSame(0, RetryPolicy::delayMs(0, 'Wed, 21 Oct 2015 07:28:00 GMT'));
    }

    public function test_without_retry_after_the_delay_backs_off_from_one_second_with_jitter(): void
    {
        $this->assertThat(RetryPolicy::delayMs(0, ''), $this->logicalAnd($this->greaterThanOrEqual(1000), $this->lessThanOrEqual(1250)));
        $this->assertThat(RetryPolicy::delayMs(1, ''), $this->logicalAnd($this->greaterThanOrEqual(2000), $this->lessThanOrEqual(2500)));
        $this->assertThat(RetryPolicy::delayMs(0, 'soon'), $this->logicalAnd($this->greaterThanOrEqual(1000), $this->lessThanOrEqual(1250)));
        $this->assertSame(30000, RetryPolicy::delayMs(10, ''));
    }
}
