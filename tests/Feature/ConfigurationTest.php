<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tumelo\PayFast\Contracts\PaymentGateway;
use Tumelo\PayFast\Contracts\SignatureGenerator;
use Tumelo\PayFast\Facades\PayFast;
use Tumelo\PayFast\PayFastServiceProvider;
use Tumelo\PayFast\Security\ItnValidator;
use Tumelo\PayFast\Tests\TestCase;

class ConfigurationTest extends TestCase
{
    #[Test]
    public function it_merges_default_config(): void
    {
        $this->assertNotNull(config('payfast'));
        $this->assertSame('10000100', config('payfast.merchant_id'));
        $this->assertTrue(config('payfast.testing'));
    }

    #[Test]
    public function it_registers_service_provider(): void
    {
        $providers = $this->app->getLoadedProviders();

        $this->assertArrayHasKey(PayFastServiceProvider::class, $providers);
    }

    #[Test]
    public function it_resolves_signature_generator(): void
    {
        $generator = $this->app->make(SignatureGenerator::class);

        $this->assertInstanceOf(\Tumelo\PayFast\Security\SignatureGenerator::class, $generator);
    }

    #[Test]
    public function it_resolves_itn_validator(): void
    {
        $validator = $this->app->make(ItnValidator::class);

        $this->assertInstanceOf(ItnValidator::class, $validator);
    }

    #[Test]
    public function it_resolves_payment_gateway(): void
    {
        $gateway = $this->app->make(PaymentGateway::class);

        $this->assertInstanceOf(\Tumelo\PayFast\PayFast::class, $gateway);
    }

    #[Test]
    public function facade_resolves_correctly(): void
    {
        $url = PayFast::getProcessUrl();

        $this->assertSame('https://sandbox.payfast.co.za/eng/process', $url);
    }

    #[Test]
    public function it_has_correct_itn_defaults(): void
    {
        $this->assertTrue(config('payfast.itn.validate_signature'));
        $this->assertIsArray(config('payfast.itn.allowed_ips'));
    }

    #[Test]
    public function it_registers_webhook_route(): void
    {
        $routes = collect($this->app['router']->getRoutes()->getRoutes());

        $webhookRoute = $routes->first(fn ($route) => $route->getName() === 'payfast.webhook');

        $this->assertNotNull($webhookRoute);
        $this->assertContains('POST', $webhookRoute->methods());
    }
}
