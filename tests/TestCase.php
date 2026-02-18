<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Tumelo\PayFast\Facades\PayFast;
use Tumelo\PayFast\PayFastServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            PayFastServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'PayFast' => PayFast::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('payfast.merchant_id', '10000100');
        $app['config']->set('payfast.merchant_key', '46f0cd694581a');
        $app['config']->set('payfast.passphrase', 'testpassphrase');
        $app['config']->set('payfast.testing', true);
        $app['config']->set('payfast.return_url', 'https://example.com/return');
        $app['config']->set('payfast.cancel_url', 'https://example.com/cancel');
        $app['config']->set('payfast.notify_url', 'https://example.com/notify');
    }
}
