<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tumelo\PayFast\Data\CustomerData;
use Tumelo\PayFast\Data\PaymentData;
use Tumelo\PayFast\Data\SubscriptionData;
use Tumelo\PayFast\Enums\BillingFrequency;
use Tumelo\PayFast\Enums\SubscriptionType;
use Tumelo\PayFast\Facades\PayFast;
use Tumelo\PayFast\Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    #[Test]
    public function it_builds_form_data_with_signature(): void
    {
        $payment = new PaymentData(
            merchantPaymentId: 'ORDER-001',
            amount: 100.00,
            itemName: 'Test Product',
            customer: new CustomerData(
                firstName: 'John',
                lastName: 'Doe',
                email: 'john@example.com',
            ),
        );

        $formData = PayFast::buildFormData($payment);

        $this->assertSame('10000100', $formData['merchant_id']);
        $this->assertSame('46f0cd694581a', $formData['merchant_key']);
        $this->assertSame('ORDER-001', $formData['m_payment_id']);
        $this->assertSame('100.00', $formData['amount']);
        $this->assertSame('Test Product', $formData['item_name']);
        $this->assertSame('John', $formData['name_first']);
        $this->assertSame('john@example.com', $formData['email_address']);
        $this->assertArrayHasKey('signature', $formData);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $formData['signature']);
    }

    #[Test]
    public function it_uses_config_urls_as_defaults(): void
    {
        $payment = new PaymentData(
            merchantPaymentId: 'ORDER-002',
            amount: 50.00,
            itemName: 'Widget',
        );

        $formData = PayFast::buildFormData($payment);

        $this->assertSame('https://example.com/return', $formData['return_url']);
        $this->assertSame('https://example.com/cancel', $formData['cancel_url']);
        $this->assertSame('https://example.com/notify', $formData['notify_url']);
    }

    #[Test]
    public function it_allows_url_overrides_per_payment(): void
    {
        $payment = new PaymentData(
            merchantPaymentId: 'ORDER-003',
            amount: 75.00,
            itemName: 'Custom Widget',
            returnUrl: 'https://custom.com/return',
            cancelUrl: 'https://custom.com/cancel',
            notifyUrl: 'https://custom.com/notify',
        );

        $formData = PayFast::buildFormData($payment);

        $this->assertSame('https://custom.com/return', $formData['return_url']);
        $this->assertSame('https://custom.com/cancel', $formData['cancel_url']);
        $this->assertSame('https://custom.com/notify', $formData['notify_url']);
    }

    #[Test]
    public function it_builds_subscription_form_data(): void
    {
        $sub = new SubscriptionData(
            merchantPaymentId: 'SUB-001',
            amount: 29.99,
            itemName: 'Monthly Plan',
            subscriptionType: SubscriptionType::STANDARD,
            frequency: BillingFrequency::MONTHLY,
            cycles: 12,
            billingDate: '2026-04-01',
            customer: new CustomerData(
                firstName: 'Jane',
                lastName: 'Smith',
                email: 'jane@example.com',
            ),
        );

        $formData = PayFast::buildSubscriptionFormData($sub);

        $this->assertSame('10000100', $formData['merchant_id']);
        $this->assertSame('SUB-001', $formData['m_payment_id']);
        $this->assertSame('29.99', $formData['amount']);
        $this->assertSame('1', $formData['subscription_type']);
        $this->assertSame('3', $formData['frequency']);
        $this->assertSame('12', $formData['cycles']);
        $this->assertSame('2026-04-01', $formData['billing_date']);
        $this->assertArrayHasKey('signature', $formData);
    }

    #[Test]
    public function it_returns_sandbox_process_url_in_test_mode(): void
    {
        $url = PayFast::getProcessUrl();

        $this->assertSame('https://sandbox.payfast.co.za/eng/process', $url);
    }

    #[Test]
    public function it_generates_and_validates_signatures(): void
    {
        $data = [
            'merchant_id' => '10000100',
            'merchant_key' => '46f0cd694581a',
            'amount' => '100.00',
            'item_name' => 'Test',
        ];

        $signature = PayFast::generateSignature($data);

        $this->assertTrue(PayFast::isValidSignature($data, $signature));
        $this->assertFalse(PayFast::isValidSignature($data, 'invalid'));
    }

    #[Test]
    public function it_includes_custom_fields_in_form_data(): void
    {
        $payment = new PaymentData(
            merchantPaymentId: 'ORDER-004',
            amount: 150.00,
            itemName: 'Custom Fields Test',
            customStrings: ['custom_str1' => 'ref-abc', 'custom_str2' => 'meta-xyz'],
            customIntegers: ['custom_int1' => 42],
        );

        $formData = PayFast::buildFormData($payment);

        $this->assertSame('ref-abc', $formData['custom_str1']);
        $this->assertSame('meta-xyz', $formData['custom_str2']);
        $this->assertSame('42', $formData['custom_int1']);
    }
}
