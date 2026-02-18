<?php

use Illuminate\Support\Facades\Route;
use Tumelo\PayFast\Http\Controllers\Api\PayFastApiController;

$prefix = config('payfast.spa.prefix', 'api/payfast');
$middleware = config('payfast.spa.middleware', ['api', 'auth:sanctum']);

Route::prefix($prefix)
    ->middleware($middleware)
    ->group(function () {
        Route::post('/initiate', [PayFastApiController::class, 'initiate'])->name('payfast.api.initiate');
        Route::post('/subscription', [PayFastApiController::class, 'subscription'])->name('payfast.api.subscription');
        Route::get('/transaction/{id}', [PayFastApiController::class, 'transaction'])->name('payfast.api.transaction');
        Route::post('/refund', [PayFastApiController::class, 'refund'])->name('payfast.api.refund');
        Route::get('/history', [PayFastApiController::class, 'history'])->name('payfast.api.history');
    });
