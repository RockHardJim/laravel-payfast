<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Data;

readonly class PaymentData
{
    /**
     * @param  string  $merchantPaymentId  Your unique payment identifier.
     * @param  float  $amount  Transaction amount in ZAR.
     * @param  string  $itemName  Name of the product or service.
     * @param  string|null  $itemDescription  Optional description.
     * @param  CustomerData|null  $customer  Customer details.
     * @param  string|null  $returnUrl  Override the configured return URL.
     * @param  string|null  $cancelUrl  Override the configured cancel URL.
     * @param  string|null  $notifyUrl  Override the configured notify URL.
     * @param  array<string, string>  $customStrings  Up to 5 custom string fields (custom_str1 to custom_str5).
     * @param  array<string, int>  $customIntegers  Up to 5 custom integer fields (custom_int1 to custom_int5).
     * @param  string|null  $emailConfirmation  Set to '1' to send payment confirmation to buyer.
     * @param  string|null  $confirmationAddress  Override buyer email for confirmation.
     */
    public function __construct(
        public string $merchantPaymentId,
        public float $amount,
        public string $itemName,
        public ?string $itemDescription = null,
        public ?CustomerData $customer = null,
        public ?string $returnUrl = null,
        public ?string $cancelUrl = null,
        public ?string $notifyUrl = null,
        public array $customStrings = [],
        public array $customIntegers = [],
        public ?string $emailConfirmation = null,
        public ?string $confirmationAddress = null,
    ) {}

    /**
     * Convert to an array in the strict PayFast field ordering.
     */
    public function toArray(): array
    {
        $data = [];

        // Customer fields
        if ($this->customer) {
            $data = array_merge($data, $this->customer->toArray());
        }

        // Payment fields
        $data['m_payment_id'] = $this->merchantPaymentId;
        $data['amount'] = number_format($this->amount, 2, '.', '');
        $data['item_name'] = $this->itemName;

        if ($this->itemDescription !== null && $this->itemDescription !== '') {
            $data['item_description'] = $this->itemDescription;
        }

        // Custom integers (1–5)
        for ($i = 1; $i <= 5; $i++) {
            $key = "custom_int{$i}";
            if (isset($this->customIntegers[$key])) {
                $data[$key] = (string) $this->customIntegers[$key];
            }
        }

        // Custom strings (1–5)
        for ($i = 1; $i <= 5; $i++) {
            $key = "custom_str{$i}";
            if (isset($this->customStrings[$key])) {
                $data[$key] = $this->customStrings[$key];
            }
        }

        // Confirmation fields
        if ($this->emailConfirmation !== null) {
            $data['email_confirmation'] = $this->emailConfirmation;
        }

        if ($this->confirmationAddress !== null) {
            $data['confirmation_address'] = $this->confirmationAddress;
        }

        return $data;
    }

    public static function fromArray(array $data): self
    {
        $customStrings = [];
        $customIntegers = [];

        for ($i = 1; $i <= 5; $i++) {
            if (isset($data["custom_str{$i}"])) {
                $customStrings["custom_str{$i}"] = $data["custom_str{$i}"];
            }
            if (isset($data["custom_int{$i}"])) {
                $customIntegers["custom_int{$i}"] = (int) $data["custom_int{$i}"];
            }
        }

        return new self(
            merchantPaymentId: $data['m_payment_id'] ?? $data['merchantPaymentId'] ?? '',
            amount: (float) ($data['amount'] ?? 0),
            itemName: $data['item_name'] ?? $data['itemName'] ?? '',
            itemDescription: $data['item_description'] ?? $data['itemDescription'] ?? null,
            customer: isset($data['email_address']) || isset($data['email'])
                ? CustomerData::fromArray($data)
                : null,
            returnUrl: $data['return_url'] ?? $data['returnUrl'] ?? null,
            cancelUrl: $data['cancel_url'] ?? $data['cancelUrl'] ?? null,
            notifyUrl: $data['notify_url'] ?? $data['notifyUrl'] ?? null,
            customStrings: $customStrings,
            customIntegers: $customIntegers,
        );
    }
}
