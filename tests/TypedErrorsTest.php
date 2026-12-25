<?php

declare(strict_types=1);

namespace DotEnv\SDK\Tests;

use DotEnv\SDK\Exceptions\ApiException;
use DotEnv\SDK\Exceptions\ConflictException;
use DotEnv\SDK\Exceptions\NotFoundException;
use DotEnv\SDK\Exceptions\RateLimitedException;
use DotEnv\SDK\Exceptions\UnauthorizedException;
use DotEnv\SDK\Exceptions\ValidationException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class TypedErrorsTest extends TestCase
{
    use FakesApi;

    private function errorFor(Response $response): ApiException
    {
        try {
            $this->fakeClient([$response], maxRetries: 0)->request('POST', 'x');
        } catch (ApiException $e) {
            return $e;
        }

        $this->fail('expected ApiException');
    }

    public function test_401_is_unauthorized(): void
    {
        $e = $this->errorFor(self::json(['message' => 'Unauthenticated.'], 401));

        $this->assertInstanceOf(UnauthorizedException::class, $e);
        $this->assertSame(401, $e->status);
        $this->assertSame('api_error', $e->errorCode);
        $this->assertSame('Unauthenticated.', $e->getMessage());
    }

    public function test_404_is_not_found_and_keeps_the_machine_code(): void
    {
        $e = $this->errorFor(self::json(['error' => 'not_found', 'message' => 'Not found'], 404));

        $this->assertInstanceOf(NotFoundException::class, $e);
        $this->assertSame(404, $e->status);
        $this->assertSame(ApiException::NOT_FOUND, $e->errorCode);
    }

    public function test_409_is_a_conflict_and_keeps_the_machine_code(): void
    {
        $e = $this->errorFor(self::json(['error' => 'key_version_conflict', 'message' => 'Key rotated', 'details' => ['current_version' => 4]], 409));

        $this->assertInstanceOf(ConflictException::class, $e);
        $this->assertSame(409, $e->status);
        $this->assertSame(ApiException::KEY_VERSION_CONFLICT, $e->errorCode);
        $this->assertSame(['current_version' => 4], $e->details);
    }

    public function test_422_keeps_the_field_errors(): void
    {
        $e = $this->errorFor(self::json([
            'message' => 'The name field is required. (and 1 more error)',
            'errors' => ['name' => ['The name field is required.'], 'abilities' => ['The abilities field is required.', 'Pick one.']],
        ], 422));

        $this->assertInstanceOf(ValidationException::class, $e);
        $this->assertSame(422, $e->status);
        $this->assertSame([
            'name' => ['The name field is required.'],
            'abilities' => ['The abilities field is required.', 'Pick one.'],
        ], $e->errors);
    }

    public function test_422_machine_code_without_field_errors(): void
    {
        $e = $this->errorFor(self::json(['error' => 'invalid_parameter_combination', 'message' => 'merge needs decrypt'], 422));

        $this->assertInstanceOf(ValidationException::class, $e);
        $this->assertSame(ApiException::INVALID_PARAMETER_COMBINATION, $e->errorCode);
        $this->assertSame([], $e->errors);
    }

    public function test_field_error_given_as_a_string(): void
    {
        $e = $this->errorFor(self::json(['message' => 'Invalid', 'errors' => ['project' => 'Unknown project', 'bad' => [1, 2]]], 400));

        $this->assertInstanceOf(ValidationException::class, $e);
        $this->assertSame(400, $e->status);
        $this->assertSame(['project' => ['Unknown project']], $e->errors);
    }

    public function test_400_without_field_errors_stays_generic(): void
    {
        $e = $this->errorFor(self::json(['message' => 'Bad request'], 400));

        $this->assertSame(ApiException::class, $e::class);
        $this->assertSame(400, $e->status);
    }

    public function test_429_carries_retry_after(): void
    {
        $e = $this->errorFor(new Response(429, ['Retry-After' => '17'], '{"message":"Too Many Attempts."}'));

        $this->assertInstanceOf(RateLimitedException::class, $e);
        $this->assertSame(429, $e->status);
        $this->assertSame(17, $e->retryAfter);
    }

    public function test_429_rounds_fractional_retry_after_up(): void
    {
        $e = $this->errorFor(new Response(429, ['Retry-After' => '1.2'], ''));

        $this->assertInstanceOf(RateLimitedException::class, $e);
        $this->assertSame(2, $e->retryAfter);
    }

    public function test_429_without_retry_after(): void
    {
        $e = $this->errorFor(new Response(429, [], '{"message":"slow down"}'));

        $this->assertInstanceOf(RateLimitedException::class, $e);
        $this->assertNull($e->retryAfter);
    }

    public function test_429_after_retries_uses_the_last_response(): void
    {
        try {
            $this->fakeClient([new Response(429, ['Retry-After' => '0']), new Response(429, ['Retry-After' => '5'])], maxRetries: 1)->request('GET', 'x');
            $this->fail('expected RateLimitedException');
        } catch (RateLimitedException $e) {
            $this->assertSame(5, $e->retryAfter);
        }
        $this->assertCount(2, $this->sent);
    }
}
