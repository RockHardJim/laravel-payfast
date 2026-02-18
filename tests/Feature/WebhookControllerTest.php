<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Tests\Feature;

use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tumelo\PayFast\Events\PaymentCompleted;
use Tumelo\PayFast\Events\PaymentFailed;
use Tumelo\PayFast\Events\PaymentPending;
use Tumelo\PayFast\Events\SubscriptionCreated;
use Tumelo\PayFast\Security\SignatureGenerator;
use Tumelo\PayFast\Tests\TestCase;

class WebhookControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Disable IP validation for testing
        $this->app['config']->set('payfast.itn.validate_ip', false);
    }

    private function makeItnData(array $overrides = []): array
    {
        $generator = new SignatureGenerator(passphrase: 'testpassphrase');

        $data = array_merge([
            'merchant_id' => '10000100',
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
        ], $overrides);

        $data['signature'] = $generator->generate($data);

        return $data;
    }

    #[Test]
    public function it_accepts_valid_itn_and_dispatches_completed_event(): void
    {
        Event::fake();

        $data = $this->makeItnData();

        $response = $this->postJson('/payfast/webhook', $data);

        $response->assertOk();
        $response->assertJson(['status' => 'ok']);

        Event::assertDispatched(PaymentCompleted::class, function ($event) {
            return $event->merchantPaymentId === 'ORDER-001'
                && $event->payFastPaymentId === '1234567';
        });
    }

    #[Test]
    public function it_dispatches_failed_event_for_failed_payment(): void
    {
        Event::fake();

        $data = $this->makeItnData(['payment_status' => 'FAILED']);

        $response = $this->postJson('/payfast/webhook', $data);

        $response->assertOk();

        Event::assertDispatched(PaymentFailed::class);
        Event::assertNotDispatched(PaymentCompleted::class);
    }

    #[Test]
    public function it_dispatches_pending_event_for_pending_payment(): void
    {
        Event::fake();

        $data = $this->makeItnData(['payment_status' => 'PENDING']);

        $response = $this->postJson('/payfast/webhook', $data);

        $response->assertOk();

        Event::assertDispatched(PaymentPending::class);
    }

    #[Test]
    public function it_dispatches_subscription_created_event_when_token_present(): void
    {
        Event::fake();

        $data = $this->makeItnData([
            'token' => 'abc-123-token',
            'payment_status' => 'COMPLETE',
        ]);

        $response = $this->postJson('/payfast/webhook', $data);

        $response->assertOk();

        Event::assertDispatched(SubscriptionCreated::class, function ($event) {
            return $event->token === 'abc-123-token';
        });
        Event::assertDispatched(PaymentCompleted::class);
    }

    #[Test]
    public function it_rejects_invalid_signature(): void
    {
        $this->app['config']->set('payfast.itn.validate_signature', true);

        $data = [
            'merchant_id' => '10000100',
            'm_payment_id' => 'ORDER-001',
            'payment_status' => 'COMPLETE',
            'amount_gross' => '100.00',
            'item_name' => 'Test',
            'signature' => 'invalid_signature',
        ];

        $response = $this->postJson('/payfast/webhook', $data);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_rejects_mismatched_merchant_id(): void
    {
        $generator = new SignatureGenerator(passphrase: 'testpassphrase');

        $data = [
            'merchant_id' => '99999',
            'm_payment_id' => 'ORDER-001',
            'payment_status' => 'COMPLETE',
            'amount_gross' => '100.00',
            'item_name' => 'Test',
        ];
        $data['signature'] = $generator->generate($data);

        $response = $this->postJson('/payfast/webhook', $data);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_provides_transaction_data_in_events(): void
    {
        Event::fake();

        $data = $this->makeItnData([
            'custom_str1' => 'order-ref',
            'custom_int1' => '42',
        ]);

        $this->postJson('/payfast/webhook', $data);

        Event::assertDispatched(PaymentCompleted::class, function ($event) {
            return $event->transaction->amountGross === '100.00'
                && $event->transaction->customer->email === 'john@example.com'
                && $event->transaction->customStrings['custom_str1'] === 'order-ref';
        });
    }
}
