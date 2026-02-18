<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Tumelo\PayFast\Data\TransactionResult;

class PaymentCompleted
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly TransactionResult $transaction,
        public readonly string $merchantPaymentId,
        public readonly string $payFastPaymentId,
        public readonly array $raw,
    ) {}

    public static function fromItn(array $data): self
    {
        $transaction = TransactionResult::fromItn($data);

        return new self(
            transaction: $transaction,
            merchantPaymentId: $transaction->merchantPaymentId,
            payFastPaymentId: $transaction->payFastPaymentId,
            raw: $data,
        );
    }
}
