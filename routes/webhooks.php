<?php

use Illuminate\Support\Facades\Route;
use Tumelo\PayFast\Http\Controllers\WebhookController;
use Tumelo\PayFast\Http\Middleware\ValidateItnRequest;

Route::post(config('payfast.webhook_route', '/payfast/webhook'), [WebhookController::class, 'handle'])
    ->middleware([ValidateItnRequest::class])
    ->withoutMiddleware(['web', \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('payfast.webhook');
