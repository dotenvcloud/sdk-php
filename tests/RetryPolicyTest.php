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

    public function test_unavailable_responses_are_retried_only_for_safe_methods(): void
    {
        $this->assertTrue(RetryPolicy::retriesStatus('GET', 503));
        $this->assertTrue(RetryPolicy::retriesStatus('head', 502));
        $this->assertFalse(RetryPolicy::retriesStatus('POST', 503));
        $this->assertFalse(RetryPolicy::retriesStatus('DELETE', 504));
        $this->assertFalse(RetryPolicy::retriesStatus('GET', 500));
    }

    public function test_network_errors_are_retried_only_for_safe_methods(): void
    {
        $this->assertTrue(RetryPolicy::retriesNetworkError('GET'));
        $this->assertFalse(RetryPolicy::retriesNetworkError('POST'));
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

    public function test_without_retry_after_the_delay_backs_off(): void
    {
        $this->assertSame(500, RetryPolicy::delayMs(0, ''));
        $this->assertSame(1000, RetryPolicy::delayMs(1, ''));
        $this->assertSame(500, RetryPolicy::delayMs(0, 'soon'));
    }
}
