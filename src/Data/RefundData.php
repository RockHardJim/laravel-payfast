<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Data;

readonly class RefundData
{
    /**
     * @param  string  $paymentId  The PayFast payment ID (pf_payment_id) to refund.
     * @param  float  $amount  Amount to refund in ZAR. Use null for full refund.
     * @param  string|null  $reason  Reason for the refund.
     */
    public function __construct(
        public string $paymentId,
        public float $amount,
        public ?string $reason = null,
    ) {}

    public function toArray(): array
    {
        return array_filter([
            'amount' => number_format($this->amount, 2, '.', ''),
            'reason' => $this->reason,
        ], fn ($value) => $value !== null && $value !== '');
    }

    public static function fromArray(array $data): self
    {
        return new self(
            paymentId: $data['payment_id'] ?? $data['paymentId'] ?? $data['pf_payment_id'] ?? '',
            amount: (float) ($data['amount'] ?? 0),
            reason: $data['reason'] ?? null,
        );
    }
}
