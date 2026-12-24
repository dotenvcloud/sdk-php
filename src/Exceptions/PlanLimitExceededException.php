<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

/**
 * The organization is over a plan limit or its metered API allowance (402).
 */
final class PlanLimitExceededException extends ApiException
{
    public function __construct(
        string $message,
        public readonly ?string $resource = null,
        public readonly ?string $upgradeUrl = null,
    ) {
        parent::__construct(self::PLAN_LIMIT_EXCEEDED, $message, 402);
    }
}
