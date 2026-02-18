<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Tests\Feature;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Tumelo\PayFast\Api\SubscriptionApi;
use Tumelo\PayFast\Tests\TestCase;

class SubscriptionApiTest extends TestCase
{
    private SubscriptionApi $api;

    protected function setUp(): void
    {
        parent::setUp();
        $this->api = $this->app->make(SubscriptionApi::class);
    }

    #[Test]
    public function it_fetches_subscription_details(): void
    {
        Http::fake([
            'api.payfast.co.za/subscriptions/*/fetch*' => Http::response([
                'response' => [
                    'amount' => 5000,
                    'cycles' => 0,
                    'frequency' => 3,
                    'status' => 1,
                    'token' => 'test-token-123',
                ],
                'status' => 'success',
            ]),
        ]);

        $result = $this->api->fetch('test-token-123');

        $this->assertIsArray($result);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'subscriptions/test-token-123/fetch');
        });
    }

    #[Test]
    public function it_pauses_a_subscription(): void
    {
        Http::fake([
            'api.payfast.co.za/subscriptions/*/pause*' => Http::response([
                'status' => 'success',
            ]),
        ]);

        $result = $this->api->pause('test-token', 2);

        $this->assertSame('success', $result['status']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'pause')
                && $request->method() === 'PUT';
        });
    }

    #[Test]
    public function it_unpauses_a_subscription(): void
    {
        Http::fake([
            'api.payfast.co.za/subscriptions/*/unpause*' => Http::response([
                'status' => 'success',
            ]),
        ]);

        $result = $this->api->unpause('test-token');

        $this->assertSame('success', $result['status']);
    }

    #[Test]
    public function it_cancels_a_subscription(): void
    {
        Http::fake([
            'api.payfast.co.za/subscriptions/*/cancel*' => Http::response([
                'status' => 'success',
            ]),
        ]);

        $result = $this->api->cancel('test-token');

        $this->assertSame('success', $result['status']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'cancel');
        });
    }

    #[Test]
    public function it_updates_a_subscription(): void
    {
        Http::fake([
            'api.payfast.co.za/subscriptions/*/update*' => Http::response([
                'status' => 'success',
            ]),
        ]);

        $result = $this->api->update('test-token', [
            'cycles' => 6,
            'amount' => 7500,
        ]);

        $this->assertSame('success', $result['status']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'update')
                && $request->method() === 'PATCH';
        });
    }

    #[Test]
    public function it_creates_adhoc_charge(): void
    {
        Http::fake([
            'api.payfast.co.za/subscriptions/*/adhoc*' => Http::response([
                'status' => 'success',
                'data' => [
                    'response' => true,
                    'pf_payment_id' => '12345',
                ],
            ]),
        ]);

        $result = $this->api->adhocCharge(
            token: 'test-token',
            amount: 99.99,
            itemName: 'One-time charge',
            itemDescription: 'Additional feature',
        );

        $this->assertSame('success', $result['status']);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'adhoc')
                && $request->method() === 'POST';
        });
    }

    #[Test]
    public function api_requests_include_authentication_headers(): void
    {
        Http::fake([
            'api.payfast.co.za/*' => Http::response(['status' => 'success']),
        ]);

        $this->api->fetch('test-token');

        Http::assertSent(function ($request) {
            return $request->hasHeader('merchant-id')
                && $request->hasHeader('version')
                && $request->hasHeader('timestamp')
                && $request->hasHeader('signature');
        });
    }
}
