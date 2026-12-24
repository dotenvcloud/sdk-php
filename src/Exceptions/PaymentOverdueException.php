<?php

declare(strict_types=1);

namespace DotEnv\SDK\Exceptions;

/**
 * The organization is suspended for an overdue invoice (402).
 */
final class PaymentOverdueException extends ApiException
{
    public function __construct(
        string $message,
        public readonly ?string $payUrl = null,
    ) {
        parent::__construct(self::PAYMENT_OVERDUE, $message, 402);
    }
}
