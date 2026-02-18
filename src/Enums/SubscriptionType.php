<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Enums;

enum SubscriptionType: int
{
    case STANDARD = 1;
    case AD_HOC = 2;

    public function label(): string
    {
        return match ($this) {
            self::STANDARD => 'Standard Subscription',
            self::AD_HOC => 'Ad Hoc / Tokenization',
        };
    }
}
