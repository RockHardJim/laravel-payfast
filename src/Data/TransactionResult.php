<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Data;

use Tumelo\PayFast\Enums\PaymentStatus;

readonly class TransactionResult
{
    public function __construct(
        public string $merchantPaymentId,
        public string $payFastPaymentId,
        public PaymentStatus $status,
        public string $amountGross,
        public string $amountFee,
        public string $amountNet,
        public string $itemName,
        public ?string $itemDescription = null,
        public ?CustomerData $customer = null,
        public ?string $token = null,
        public array $customStrings = [],
        public array $customIntegers = [],
        public array $raw = [],
    ) {}

    public function isSuccessful(): bool
    {
        return $this->status->isSuccessful();
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    public function isFailed(): bool
    {
        return $this->status->isFailed();
    }

    public static function fromItn(array $data): self
    {
        $customStrings = [];
        $customIntegers = [];

        for ($i = 1; $i <= 5; $i++) {
            if (! empty($data["custom_str{$i}"])) {
                $customStrings["custom_str{$i}"] = $data["custom_str{$i}"];
            }
            if (! empty($data["custom_int{$i}"])) {
                $customIntegers["custom_int{$i}"] = (int) $data["custom_int{$i}"];
            }
        }

        $customer = null;
        if (! empty($data['email_address'])) {
            $customer = CustomerData::fromArray($data);
        }

        return new self(
            merchantPaymentId: $data['m_payment_id'] ?? '',
            payFastPaymentId: $data['pf_payment_id'] ?? '',
            status: PaymentStatus::from($data['payment_status'] ?? 'FAILED'),
            amountGross: $data['amount_gross'] ?? '0.00',
            amountFee: $data['amount_fee'] ?? '0.00',
            amountNet: $data['amount_net'] ?? '0.00',
            itemName: $data['item_name'] ?? '',
            itemDescription: $data['item_description'] ?? null,
            customer: $customer,
            token: $data['token'] ?? null,
            customStrings: $customStrings,
            customIntegers: $customIntegers,
            raw: $data,
        );
    }

    public function toArray(): array
    {
        return [
            'm_payment_id' => $this->merchantPaymentId,
            'pf_payment_id' => $this->payFastPaymentId,
            'payment_status' => $this->status->value,
            'amount_gross' => $this->amountGross,
            'amount_fee' => $this->amountFee,
            'amount_net' => $this->amountNet,
            'item_name' => $this->itemName,
            'item_description' => $this->itemDescription,
            'token' => $this->token,
            ...$this->customStrings,
            ...$this->customIntegers,
        ];
    }
}
