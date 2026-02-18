<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Enums;

enum PaymentStatus: string
{
    case COMPLETE = 'COMPLETE';
    case PENDING = 'PENDING';
    case FAILED = 'FAILED';

    public function label(): string
    {
        return match ($this) {
            self::COMPLETE => 'Payment Complete',
            self::PENDING => 'Payment Pending',
            self::FAILED => 'Payment Failed',
        };
    }

    public function isSuccessful(): bool
    {
        return $this === self::COMPLETE;
    }

    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    public function isFailed(): bool
    {
        return $this === self::FAILED;
    }
}
