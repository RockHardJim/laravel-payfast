<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tumelo\PayFast\Enums\BillingFrequency;
use Tumelo\PayFast\Enums\PaymentMethod;
use Tumelo\PayFast\Enums\PaymentStatus;
use Tumelo\PayFast\Enums\SubscriptionType;

class EnumTest extends TestCase
{
    #[Test]
    public function payment_status_has_correct_values(): void
    {
        $this->assertSame('COMPLETE', PaymentStatus::COMPLETE->value);
        $this->assertSame('PENDING', PaymentStatus::PENDING->value);
        $this->assertSame('FAILED', PaymentStatus::FAILED->value);
    }

    #[Test]
    public function payment_status_has_labels(): void
    {
        $this->assertSame('Payment Complete', PaymentStatus::COMPLETE->label());
        $this->assertSame('Payment Pending', PaymentStatus::PENDING->label());
        $this->assertSame('Payment Failed', PaymentStatus::FAILED->label());
    }

    #[Test]
    public function payment_status_boolean_checks(): void
    {
        $this->assertTrue(PaymentStatus::COMPLETE->isSuccessful());
        $this->assertFalse(PaymentStatus::COMPLETE->isPending());
        $this->assertFalse(PaymentStatus::COMPLETE->isFailed());

        $this->assertTrue(PaymentStatus::PENDING->isPending());
        $this->assertTrue(PaymentStatus::FAILED->isFailed());
    }

    #[Test]
    public function subscription_type_has_correct_values(): void
    {
        $this->assertSame(1, SubscriptionType::STANDARD->value);
        $this->assertSame(2, SubscriptionType::AD_HOC->value);
    }

    #[Test]
    public function billing_frequency_has_correct_values(): void
    {
        $this->assertSame(3, BillingFrequency::MONTHLY->value);
        $this->assertSame(4, BillingFrequency::QUARTERLY->value);
        $this->assertSame(5, BillingFrequency::BIANNUALLY->value);
        $this->assertSame(6, BillingFrequency::ANNUALLY->value);
    }

    #[Test]
    public function billing_frequency_has_labels(): void
    {
        $this->assertSame('Monthly', BillingFrequency::MONTHLY->label());
        $this->assertSame('Quarterly', BillingFrequency::QUARTERLY->label());
        $this->assertSame('Bi-Annually', BillingFrequency::BIANNUALLY->label());
        $this->assertSame('Annually', BillingFrequency::ANNUALLY->label());
    }

    #[Test]
    public function payment_method_has_correct_values(): void
    {
        $this->assertSame('cc', PaymentMethod::CREDIT_CARD->value);
        $this->assertSame('dc', PaymentMethod::DEBIT_CARD->value);
        $this->assertSame('eft', PaymentMethod::INSTANT_EFT->value);
        $this->assertSame('mp', PaymentMethod::MASTERPASS->value);
    }

    #[Test]
    public function payment_method_has_labels(): void
    {
        $this->assertSame('Credit Card', PaymentMethod::CREDIT_CARD->label());
        $this->assertSame('Instant EFT', PaymentMethod::INSTANT_EFT->label());
        $this->assertSame('SnapScan', PaymentMethod::SNAPSCAN->label());
    }

    #[Test]
    public function enums_can_be_created_from_values(): void
    {
        $this->assertSame(PaymentStatus::COMPLETE, PaymentStatus::from('COMPLETE'));
        $this->assertSame(SubscriptionType::AD_HOC, SubscriptionType::from(2));
        $this->assertSame(BillingFrequency::QUARTERLY, BillingFrequency::from(4));
        $this->assertSame(PaymentMethod::INSTANT_EFT, PaymentMethod::from('eft'));
    }
}
