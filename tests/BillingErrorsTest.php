<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Client;
use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Exceptions\ForbiddenException;
use DotEnv\SDK\Exceptions\PaymentOverdueException;
use DotEnv\SDK\Exceptions\PlanLimitExceededException;
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class BillingErrorsTest extends TestCase
{
    private function errorFor(int $status, string $body): ApiException
    {
        $http = new HttpClient(['handler' => HandlerStack::create(new MockHandler([new Response($status, [], $body)])), 'http_errors' => false]);

        try {
            (new Client('k', 'o', 'https://api.example.test', $http))->request('GET', 'x');
        } catch (ApiException $e) {
            return $e;
        }

        $this->fail('expected ApiException');
    }

    public function test_plan_limit_exceeded_carries_the_upgrade_link(): void
    {
        $e = $this->errorFor(402, '{"message":"Your organization has exceeded its project limit. Please upgrade your plan to continue.",'
            .'"error":"plan_limit_exceeded","resource":"projects","usage":{"used":3,"limit":2},"upgrade_url":"https://dotenv.cloud/o/abc/billing"}');

        $this->assertInstanceOf(PlanLimitExceededException::class, $e);
        $this->assertSame(ApiException::PLAN_LIMIT_EXCEEDED, $e->errorCode);
        $this->assertSame(402, $e->status);
        $this->assertSame('Your organization has exceeded its project limit. Please upgrade your plan to continue.', $e->getMessage());
        $this->assertSame('projects', $e->resource);
        $this->assertSame('https://dotenv.cloud/o/abc/billing', $e->upgradeUrl);
    }

    public function test_plan_limit_exceeded_without_an_upgrade_link(): void
    {
        $e = $this->errorFor(402, '{"error":"plan_limit_exceeded","message":"Project limit reached","resource":"projects","limit":2}');

        $this->assertInstanceOf(PlanLimitExceededException::class, $e);
        $this->assertNull($e->upgradeUrl);
    }

    public function test_payment_overdue_carries_the_pay_link(): void
    {
        $e = $this->errorFor(402, '{"error":"payment_overdue","message":"This organization is suspended until its overdue invoices are paid.",'
            .'"pay_url":"https://dotenv.cloud/pay/inv_1"}');

        $this->assertInstanceOf(PaymentOverdueException::class, $e);
        $this->assertSame(ApiException::PAYMENT_OVERDUE, $e->errorCode);
        $this->assertSame('https://dotenv.cloud/pay/inv_1', $e->payUrl);
    }

    public function test_forbidden_names_the_required_permission(): void
    {
        $e = $this->errorFor(403, '{"error":"insufficient_permissions","message":"Insufficient permissions","required_permission":"secret:decrypt"}');

        $this->assertInstanceOf(ForbiddenException::class, $e);
        $this->assertSame(ApiException::INSUFFICIENT_PERMISSIONS, $e->errorCode);
        $this->assertSame(403, $e->status);
        $this->assertSame('secret:decrypt', $e->requiredPermission);
    }

    public function test_any_forbidden_response_is_a_forbidden_exception_keeping_its_code(): void
    {
        $locked = $this->errorFor(403, '{"error":"version_locked","message":"Locked","details":{"plan":"free"}}');
        $suspended = $this->errorFor(403, '{"message":"Your organization has been suspended.","reason":"Terms violation"}');

        $this->assertInstanceOf(ForbiddenException::class, $locked);
        $this->assertSame(ApiException::VERSION_LOCKED, $locked->errorCode);
        $this->assertSame(['plan' => 'free'], $locked->details);
        $this->assertNull($locked->requiredPermission);
        $this->assertInstanceOf(ForbiddenException::class, $suspended);
        $this->assertSame('api_error', $suspended->errorCode);
        $this->assertSame('Your organization has been suspended.', $suspended->getMessage());
    }

    public function test_unknown_payment_required_code_stays_a_plain_api_exception(): void
    {
        $unknown = $this->errorFor(402, '{"error":"something_else","message":"nope"}');

        $this->assertSame(ApiException::class, $unknown::class);
        $this->assertSame('something_else', $unknown->errorCode);
    }
}
