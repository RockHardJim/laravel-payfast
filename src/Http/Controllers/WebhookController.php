<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Tumelo\PayFast\Data\TransactionResult;
use Tumelo\PayFast\Enums\PaymentStatus;
use Tumelo\PayFast\Events\PaymentCompleted;
use Tumelo\PayFast\Events\PaymentFailed;
use Tumelo\PayFast\Events\PaymentPending;
use Tumelo\PayFast\Events\SubscriptionCreated;

class WebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        $data = $request->all();
        $status = PaymentStatus::tryFrom($data['payment_status'] ?? '');
        $transaction = TransactionResult::fromItn($data);

        // Dispatch subscription event if a token is present (new subscription)
        if (! empty($data['token']) && $status === PaymentStatus::COMPLETE) {
            SubscriptionCreated::dispatch(
                $transaction,
                $data['token'],
                $data,
            );
        }

        // Dispatch payment status events
        match ($status) {
            PaymentStatus::COMPLETE => PaymentCompleted::dispatch(
                $transaction,
                $transaction->merchantPaymentId,
                $transaction->payFastPaymentId,
                $data,
            ),
            PaymentStatus::FAILED => PaymentFailed::dispatch(
                $transaction,
                $transaction->merchantPaymentId,
                $transaction->payFastPaymentId,
                $data,
            ),
            PaymentStatus::PENDING => PaymentPending::dispatch(
                $transaction,
                $transaction->merchantPaymentId,
                $transaction->payFastPaymentId,
                $data,
            ),
            default => null,
        };

        return response()->json(['status' => 'ok']);
    }
}
