<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RefundProcessed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly string $payFastPaymentId,
        public readonly float $amount,
        public readonly array $raw,
    ) {}
}
