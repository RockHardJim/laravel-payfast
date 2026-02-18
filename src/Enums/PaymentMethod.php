<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Enums;

enum PaymentMethod: string
{
    case CREDIT_CARD = 'cc';
    case DEBIT_CARD = 'dc';
    case INSTANT_EFT = 'eft';
    case MASTERPASS = 'mp';
    case MOBICRED = 'mc';
    case SNAPSCAN = 'ss';
    case ZAPPER = 'zp';
    case STORE = 'sc';

    public function label(): string
    {
        return match ($this) {
            self::CREDIT_CARD => 'Credit Card',
            self::DEBIT_CARD => 'Debit Card',
            self::INSTANT_EFT => 'Instant EFT',
            self::MASTERPASS => 'Masterpass',
            self::MOBICRED => 'Mobicred',
            self::SNAPSCAN => 'SnapScan',
            self::ZAPPER => 'Zapper',
            self::STORE => 'Store Card',
        };
    }
}
