<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Data;

readonly class SplitPaymentData
{
    /**
     * @param  string  $merchantId  The secondary merchant's PayFast ID.
     * @param  int|null  $amount  Fixed amount to split (in cents).
     * @param  int|null  $percentage  Percentage to split (1-100).
     * @param  int  $minAmount  Minimum amount for the split (in cents).
     * @param  int  $maxAmount  Maximum amount for the split (in cents, 0 = unlimited).
     */
    public function __construct(
        public string $merchantId,
        public ?int $amount = null,
        public ?int $percentage = null,
        public int $minAmount = 0,
        public int $maxAmount = 0,
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'split_payment' => [
                'merchant_id' => $this->merchantId,
                'amount' => $this->amount,
                'percentage' => $this->percentage,
                'min' => $this->minAmount,
                'max' => $this->maxAmount,
            ],
        ]);
    }

    public static function fromArray(array $data): self
    {
        $split = $data['split_payment'] ?? $data;

        return new self(
            merchantId: $split['merchant_id'] ?? $split['merchantId'] ?? '',
            amount: isset($split['amount']) ? (int) $split['amount'] : null,
            percentage: isset($split['percentage']) ? (int) $split['percentage'] : null,
            minAmount: (int) ($split['min'] ?? $split['minAmount'] ?? 0),
            maxAmount: (int) ($split['max'] ?? $split['maxAmount'] ?? 0),
        );
    }
}
