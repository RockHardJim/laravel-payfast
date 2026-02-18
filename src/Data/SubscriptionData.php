<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Data;

use Tumelo\PayFast\Enums\BillingFrequency;
use Tumelo\PayFast\Enums\SubscriptionType;

readonly class SubscriptionData
{
    /**
     * @param  string  $merchantPaymentId  Your unique payment identifier.
     * @param  float  $amount  Subscription amount in ZAR.
     * @param  string  $itemName  Name of the subscription plan.
     * @param  SubscriptionType  $subscriptionType  Standard (1) or Ad Hoc (2).
     * @param  BillingFrequency  $frequency  Billing frequency.
     * @param  int  $cycles  Number of billing cycles (0 = indefinite).
     * @param  string|null  $billingDate  First charge date (YYYY-MM-DD). Defaults to today.
     * @param  string|null  $itemDescription  Optional description.
     * @param  CustomerData|null  $customer  Customer details.
     * @param  string|null  $returnUrl  Override the configured return URL.
     * @param  string|null  $cancelUrl  Override the configured cancel URL.
     * @param  string|null  $notifyUrl  Override the configured notify URL.
     * @param  array<string, string>  $customStrings  Up to 5 custom string fields.
     * @param  array<string, int>  $customIntegers  Up to 5 custom integer fields.
     */
    public function __construct(
        public string $merchantPaymentId,
        public float $amount,
        public string $itemName,
        public SubscriptionType $subscriptionType = SubscriptionType::STANDARD,
        public BillingFrequency $frequency = BillingFrequency::MONTHLY,
        public int $cycles = 0,
        public ?string $billingDate = null,
        public ?string $itemDescription = null,
        public ?CustomerData $customer = null,
        public ?string $returnUrl = null,
        public ?string $cancelUrl = null,
        public ?string $notifyUrl = null,
        public array $customStrings = [],
        public array $customIntegers = [],
    ) {}

    public function toArray(): array
    {
        $data = [];

        if ($this->customer) {
            $data = array_merge($data, $this->customer->toArray());
        }

        $data['m_payment_id'] = $this->merchantPaymentId;
        $data['amount'] = number_format($this->amount, 2, '.', '');
        $data['item_name'] = $this->itemName;

        if ($this->itemDescription !== null && $this->itemDescription !== '') {
            $data['item_description'] = $this->itemDescription;
        }

        for ($i = 1; $i <= 5; $i++) {
            $key = "custom_int{$i}";
            if (isset($this->customIntegers[$key])) {
                $data[$key] = (string) $this->customIntegers[$key];
            }
        }

        for ($i = 1; $i <= 5; $i++) {
            $key = "custom_str{$i}";
            if (isset($this->customStrings[$key])) {
                $data[$key] = $this->customStrings[$key];
            }
        }

        $data['subscription_type'] = (string) $this->subscriptionType->value;
        $data['billing_date'] = $this->billingDate ?? date('Y-m-d');
        $data['recurring_amount'] = number_format($this->amount, 2, '.', '');
        $data['frequency'] = (string) $this->frequency->value;
        $data['cycles'] = (string) $this->cycles;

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
            subscriptionType: SubscriptionType::from((int) ($data['subscription_type'] ?? 1)),
            frequency: BillingFrequency::from((int) ($data['frequency'] ?? 3)),
            cycles: (int) ($data['cycles'] ?? 0),
            billingDate: $data['billing_date'] ?? $data['billingDate'] ?? null,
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
