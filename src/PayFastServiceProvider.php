<?php

declare(strict_types=1);

namespace Tumelo\PayFast;

use Illuminate\Support\ServiceProvider;
use Tumelo\PayFast\Api\PayFastClient;
use Tumelo\PayFast\Api\RefundApi;
use Tumelo\PayFast\Api\SubscriptionApi;
use Tumelo\PayFast\Api\TransactionApi;
use Tumelo\PayFast\Contracts\PaymentGateway;
use Tumelo\PayFast\Contracts\SignatureGenerator as SignatureGeneratorContract;
use Tumelo\PayFast\Http\Controllers\Api\PayFastApiController;
use Tumelo\PayFast\Http\Controllers\WebhookController;
use Tumelo\PayFast\Security\ItnValidator;
use Tumelo\PayFast\Security\SignatureGenerator;

class PayFastServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/payfast.php', 'payfast');

        $this->app->singleton(SignatureGeneratorContract::class, function ($app) {
            return new SignatureGenerator(
                passphrase: config('payfast.passphrase', ''),
            );
        });

        $this->app->singleton(ItnValidator::class, function ($app) {
            return new ItnValidator(
                signatureGenerator: $app->make(SignatureGeneratorContract::class),
                merchantId: config('payfast.merchant_id'),
                validateIp: config('payfast.itn.validate_ip', true),
                allowedIps: config('payfast.itn.allowed_ips', []),
                validateSignature: config('payfast.itn.validate_signature', true),
                testing: config('payfast.testing', true),
            );
        });

        $this->app->singleton(PayFastClient::class, function ($app) {
            return new PayFastClient(
                merchantId: config('payfast.merchant_id'),
                merchantKey: config('payfast.merchant_key'),
                passphrase: config('payfast.passphrase', ''),
                testing: config('payfast.testing', true),
                baseUrls: config('payfast.urls'),
            );
        });

        $this->app->singleton(SubscriptionApi::class, fn ($app) => new SubscriptionApi(
            client: $app->make(PayFastClient::class),
        ));

        $this->app->singleton(RefundApi::class, fn ($app) => new RefundApi(
            client: $app->make(PayFastClient::class),
        ));

        $this->app->singleton(TransactionApi::class, fn ($app) => new TransactionApi(
            client: $app->make(PayFastClient::class),
        ));

        $this->app->singleton(PaymentGateway::class, PayFast::class);

        $this->app->singleton(PayFast::class, function ($app) {
            return new PayFast(
                signatureGenerator: $app->make(SignatureGeneratorContract::class),
                client: $app->make(PayFastClient::class),
                subscriptionApi: $app->make(SubscriptionApi::class),
                refundApi: $app->make(RefundApi::class),
                transactionApi: $app->make(TransactionApi::class),
                config: config('payfast'),
            );
        });
    }

    public function boot(): void
    {
        $this->registerPublishing();
        $this->registerRoutes();
        $this->registerViews();
    }

    protected function registerPublishing(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/payfast.php' => config_path('payfast.php'),
            ], 'payfast-config');

            $this->publishes([
                __DIR__ . '/../resources/views' => resource_path('views/vendor/payfast'),
            ], 'payfast-views');

            $this->publishes([
                __DIR__ . '/../stubs/vue' => resource_path('js/components/payfast'),
            ], 'payfast-vue');

            $this->publishes([
                __DIR__ . '/../stubs/react' => resource_path('js/components/payfast'),
            ], 'payfast-react');
        }
    }

    protected function registerRoutes(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/../routes/webhooks.php');

        if (config('payfast.spa.enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
        }
    }

    protected function registerViews(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'payfast');
    }
}
