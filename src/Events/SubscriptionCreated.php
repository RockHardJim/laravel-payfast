<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Tumelo\PayFast\Data\TransactionResult;

class SubscriptionCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly TransactionResult $transaction,
        public readonly string $token,
        public readonly array $raw,
    ) {}
}
