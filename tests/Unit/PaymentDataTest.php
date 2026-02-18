<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tumelo\PayFast\Data\CustomerData;
use Tumelo\PayFast\Data\PaymentData;
use Tumelo\PayFast\Data\RefundData;
use Tumelo\PayFast\Data\SubscriptionData;
use Tumelo\PayFast\Data\TransactionResult;
use Tumelo\PayFast\Enums\BillingFrequency;
use Tumelo\PayFast\Enums\PaymentStatus;
use Tumelo\PayFast\Enums\SubscriptionType;

class PaymentDataTest extends TestCase
{
    #[Test]
    public function customer_data_converts_to_array(): void
    {
        $customer = new CustomerData(
            firstName: 'John',
            lastName: 'Doe',
            email: 'john@example.com',
            cellNumber: '0821234567',
        );

        $array = $customer->toArray();

        $this->assertSame('John', $array['name_first']);
        $this->assertSame('Doe', $array['name_last']);
        $this->assertSame('john@example.com', $array['email_address']);
        $this->assertSame('0821234567', $array['cell_number']);
    }

    #[Test]
    public function customer_data_excludes_null_values(): void
    {
        $customer = new CustomerData(
            firstName: 'John',
            lastName: 'Doe',
            email: 'john@example.com',
        );

        $array = $customer->toArray();

        $this->assertArrayNotHasKey('cell_number', $array);
    }

    #[Test]
    public function customer_data_creates_from_array(): void
    {
        $customer = CustomerData::fromArray([
            'name_first' => 'Jane',
            'name_last' => 'Smith',
            'email_address' => 'jane@example.com',
        ]);

        $this->assertSame('Jane', $customer->firstName);
        $this->assertSame('Smith', $customer->lastName);
        $this->assertSame('jane@example.com', $customer->email);
    }

    #[Test]
    public function payment_data_converts_to_array(): void
    {
        $payment = new PaymentData(
            merchantPaymentId: 'ORDER-001',
            amount: 199.99,
            itemName: 'Premium Widget',
            itemDescription: 'A great widget',
            customer: new CustomerData(
                firstName: 'John',
                lastName: 'Doe',
                email: 'john@example.com',
            ),
            customStrings: ['custom_str1' => 'ref123'],
            customIntegers: ['custom_int1' => 42],
        );

        $array = $payment->toArray();

        $this->assertSame('ORDER-001', $array['m_payment_id']);
        $this->assertSame('199.99', $array['amount']);
        $this->assertSame('Premium Widget', $array['item_name']);
        $this->assertSame('A great widget', $array['item_description']);
        $this->assertSame('John', $array['name_first']);
        $this->assertSame('ref123', $array['custom_str1']);
        $this->assertSame('42', $array['custom_int1']);
    }

    #[Test]
    public function payment_data_formats_amount_with_two_decimals(): void
    {
        $payment = new PaymentData(
            merchantPaymentId: 'ORDER-002',
            amount: 100,
            itemName: 'Test',
        );

        $array = $payment->toArray();

        $this->assertSame('100.00', $array['amount']);
    }

    #[Test]
    public function payment_data_creates_from_array(): void
    {
        $payment = PaymentData::fromArray([
            'm_payment_id' => 'ORDER-003',
            'amount' => '250.50',
            'item_name' => 'Widget',
            'email_address' => 'test@example.com',
            'name_first' => 'Test',
            'name_last' => 'User',
            'custom_str1' => 'hello',
        ]);

        $this->assertSame('ORDER-003', $payment->merchantPaymentId);
        $this->assertSame(250.50, $payment->amount);
        $this->assertNotNull($payment->customer);
        $this->assertSame('test@example.com', $payment->customer->email);
        $this->assertSame('hello', $payment->customStrings['custom_str1']);
    }

    #[Test]
    public function subscription_data_converts_to_array(): void
    {
        $sub = new SubscriptionData(
            merchantPaymentId: 'SUB-001',
            amount: 49.99,
            itemName: 'Monthly Plan',
            subscriptionType: SubscriptionType::STANDARD,
            frequency: BillingFrequency::MONTHLY,
            cycles: 12,
            billingDate: '2026-03-01',
        );

        $array = $sub->toArray();

        $this->assertSame('SUB-001', $array['m_payment_id']);
        $this->assertSame('49.99', $array['amount']);
        $this->assertSame('1', $array['subscription_type']);
        $this->assertSame('3', $array['frequency']);
        $this->assertSame('12', $array['cycles']);
        $this->assertSame('2026-03-01', $array['billing_date']);
        $this->assertSame('49.99', $array['recurring_amount']);
    }

    #[Test]
    public function subscription_data_defaults_billing_date_to_today(): void
    {
        $sub = new SubscriptionData(
            merchantPaymentId: 'SUB-002',
            amount: 29.99,
            itemName: 'Plan',
        );

        $array = $sub->toArray();

        $this->assertSame(date('Y-m-d'), $array['billing_date']);
    }

    #[Test]
    public function transaction_result_creates_from_itn(): void
    {
        $data = [
            'm_payment_id' => 'ORDER-001',
            'pf_payment_id' => '1234567',
            'payment_status' => 'COMPLETE',
            'amount_gross' => '100.00',
            'amount_fee' => '-2.30',
            'amount_net' => '97.70',
            'item_name' => 'Test Product',
            'name_first' => 'John',
            'name_last' => 'Doe',
            'email_address' => 'john@example.com',
            'custom_str1' => 'ref',
            'token' => 'abc123',
        ];

        $result = TransactionResult::fromItn($data);

        $this->assertSame('ORDER-001', $result->merchantPaymentId);
        $this->assertSame('1234567', $result->payFastPaymentId);
        $this->assertTrue($result->isSuccessful());
        $this->assertSame(PaymentStatus::COMPLETE, $result->status);
        $this->assertSame('100.00', $result->amountGross);
        $this->assertSame('abc123', $result->token);
        $this->assertNotNull($result->customer);
        $this->assertSame('john@example.com', $result->customer->email);
        $this->assertSame('ref', $result->customStrings['custom_str1']);
    }

    #[Test]
    public function transaction_result_status_checks(): void
    {
        $complete = TransactionResult::fromItn(['payment_status' => 'COMPLETE', 'm_payment_id' => '', 'pf_payment_id' => '', 'amount_gross' => '0', 'amount_fee' => '0', 'amount_net' => '0', 'item_name' => '']);
        $pending = TransactionResult::fromItn(['payment_status' => 'PENDING', 'm_payment_id' => '', 'pf_payment_id' => '', 'amount_gross' => '0', 'amount_fee' => '0', 'amount_net' => '0', 'item_name' => '']);
        $failed = TransactionResult::fromItn(['payment_status' => 'FAILED', 'm_payment_id' => '', 'pf_payment_id' => '', 'amount_gross' => '0', 'amount_fee' => '0', 'amount_net' => '0', 'item_name' => '']);

        $this->assertTrue($complete->isSuccessful());
        $this->assertTrue($pending->isPending());
        $this->assertTrue($failed->isFailed());
    }

    #[Test]
    public function refund_data_converts_to_array(): void
    {
        $refund = new RefundData(
            paymentId: 'pf_123',
            amount: 50.00,
            reason: 'Customer request',
        );

        $array = $refund->toArray();

        $this->assertSame('50.00', $array['amount']);
        $this->assertSame('Customer request', $array['reason']);
    }

    #[Test]
    public function refund_data_excludes_null_reason(): void
    {
        $refund = new RefundData(
            paymentId: 'pf_123',
            amount: 50.00,
        );

        $array = $refund->toArray();

        $this->assertArrayNotHasKey('reason', $array);
    }
}
