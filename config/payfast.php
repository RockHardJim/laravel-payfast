<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PayFast Merchant Credentials
    |--------------------------------------------------------------------------
    |
    | Your PayFast merchant ID, key, and passphrase. These are available
    | from the PayFast dashboard under Settings > Developer Settings.
    |
    */

    'merchant_id' => env('PAYFAST_MERCHANT_ID', ''),
    'merchant_key' => env('PAYFAST_MERCHANT_KEY', ''),
    'passphrase' => env('PAYFAST_PASSPHRASE', ''),

    /*
    |--------------------------------------------------------------------------
    | Testing Mode
    |--------------------------------------------------------------------------
    |
    | When enabled, the package uses the PayFast sandbox environment.
    | Set to false for production payments.
    |
    */

    'testing' => env('PAYFAST_TESTING', true),

    /*
    |--------------------------------------------------------------------------
    | Callback URLs
    |--------------------------------------------------------------------------
    |
    | Default URLs for payment callbacks. These can be overridden per payment
    | by passing values in the PaymentData DTO.
    |
    */

    'return_url' => env('PAYFAST_RETURN_URL', ''),
    'cancel_url' => env('PAYFAST_CANCEL_URL', ''),
    'notify_url' => env('PAYFAST_NOTIFY_URL', ''),

    /*
    |--------------------------------------------------------------------------
    | PayFast URLs
    |--------------------------------------------------------------------------
    |
    | Base URLs for sandbox and production environments. You should not
    | need to change these unless PayFast updates their endpoints.
    |
    */

    'urls' => [
        'sandbox' => 'https://sandbox.payfast.co.za',
        'production' => 'https://www.payfast.co.za',
    ],

    /*
    |--------------------------------------------------------------------------
    | ITN (Instant Transaction Notification) Settings
    |--------------------------------------------------------------------------
    |
    | Configure validation rules for incoming ITN webhook requests.
    | IP validation ensures requests originate from PayFast servers.
    |
    */

    'itn' => [
        'validate_ip' => env('PAYFAST_VALIDATE_IP', true),
        'allowed_ips' => [
            '197.97.145.144/28',
            '41.74.179.192/27',
        ],
        'validate_signature' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook Route
    |--------------------------------------------------------------------------
    |
    | The URI path where ITN notifications will be received. This route
    | is automatically registered by the service provider.
    |
    */

    'webhook_route' => '/payfast/webhook',

    /*
    |--------------------------------------------------------------------------
    | SPA API Settings
    |--------------------------------------------------------------------------
    |
    | Configuration for the JSON API endpoints used by Vue/React SPAs.
    | Disable if you only use Blade templates.
    |
    */

    'spa' => [
        'enabled' => env('PAYFAST_SPA_ENABLED', false),
        'prefix' => 'api/payfast',
        'middleware' => ['api', 'auth:sanctum'],
    ],

];
