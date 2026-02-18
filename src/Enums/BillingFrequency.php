<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Enums;

enum BillingFrequency: int
{
    case MONTHLY = 3;
    case QUARTERLY = 4;
    case BIANNUALLY = 5;
    case ANNUALLY = 6;

    public function label(): string
    {
        return match ($this) {
            self::MONTHLY => 'Monthly',
            self::QUARTERLY => 'Quarterly',
            self::BIANNUALLY => 'Bi-Annually',
            self::ANNUALLY => 'Annually',
        };
    }
}
