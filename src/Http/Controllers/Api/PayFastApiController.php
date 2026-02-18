<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Http\Controllers\Api;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Tumelo\PayFast\Data\CustomerData;
use Tumelo\PayFast\Data\PaymentData;
use Tumelo\PayFast\Data\RefundData;
use Tumelo\PayFast\Data\SubscriptionData;
use Tumelo\PayFast\Enums\BillingFrequency;
use Tumelo\PayFast\Enums\SubscriptionType;
use Tumelo\PayFast\Exceptions\ApiException;
use Tumelo\PayFast\Facades\PayFast;

class PayFastApiController extends Controller
{
    /**
     * Initiate a payment and return form data (for redirect) or UUID (for onsite).
     */
    public function initiate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'merchant_payment_id' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'item_name' => 'required|string|max:255',
            'item_description' => 'nullable|string|max:255',
            'customer.first_name' => 'nullable|string|max:100',
            'customer.last_name' => 'nullable|string|max:100',
            'customer.email' => 'nullable|email|max:255',
            'customer.cell_number' => 'nullable|string|max:20',
            'return_url' => 'nullable|url',
            'cancel_url' => 'nullable|url',
            'notify_url' => 'nullable|url',
            'onsite' => 'nullable|boolean',
        ]);

        $customer = null;
        if (! empty($validated['customer'])) {
            $customer = new CustomerData(
                firstName: $validated['customer']['first_name'] ?? '',
                lastName: $validated['customer']['last_name'] ?? '',
                email: $validated['customer']['email'] ?? '',
                cellNumber: $validated['customer']['cell_number'] ?? null,
            );
        }

        $paymentData = new PaymentData(
            merchantPaymentId: $validated['merchant_payment_id'],
            amount: (float) $validated['amount'],
            itemName: $validated['item_name'],
            itemDescription: $validated['item_description'] ?? null,
            customer: $customer,
            returnUrl: $validated['return_url'] ?? null,
            cancelUrl: $validated['cancel_url'] ?? null,
            notifyUrl: $validated['notify_url'] ?? null,
        );

        if (! empty($validated['onsite'])) {
            try {
                $result = PayFast::onsite($paymentData);

                return response()->json([
                    'success' => true,
                    'type' => 'onsite',
                    'uuid' => $result['uuid'],
                    'process_url' => $result['process_url'],
                ]);
            } catch (ApiException $e) {
                return response()->json([
                    'success' => false,
                    'error' => $e->getMessage(),
                ], 422);
            }
        }

        $formData = PayFast::buildFormData($paymentData);

        return response()->json([
            'success' => true,
            'type' => 'redirect',
            'process_url' => PayFast::getProcessUrl(),
            'form_data' => $formData,
        ]);
    }

    /**
     * Initiate a subscription payment.
     */
    public function subscription(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'merchant_payment_id' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'item_name' => 'required|string|max:255',
            'subscription_type' => 'nullable|integer|in:1,2',
            'frequency' => 'nullable|integer|in:3,4,5,6',
            'cycles' => 'nullable|integer|min:0',
            'billing_date' => 'nullable|date|date_format:Y-m-d',
            'customer.first_name' => 'nullable|string|max:100',
            'customer.last_name' => 'nullable|string|max:100',
            'customer.email' => 'nullable|email|max:255',
            'return_url' => 'nullable|url',
            'cancel_url' => 'nullable|url',
            'notify_url' => 'nullable|url',
        ]);

        $customer = null;
        if (! empty($validated['customer'])) {
            $customer = new CustomerData(
                firstName: $validated['customer']['first_name'] ?? '',
                lastName: $validated['customer']['last_name'] ?? '',
                email: $validated['customer']['email'] ?? '',
            );
        }

        $subscriptionData = new SubscriptionData(
            merchantPaymentId: $validated['merchant_payment_id'],
            amount: (float) $validated['amount'],
            itemName: $validated['item_name'],
            subscriptionType: SubscriptionType::from($validated['subscription_type'] ?? 1),
            frequency: BillingFrequency::from($validated['frequency'] ?? 3),
            cycles: (int) ($validated['cycles'] ?? 0),
            billingDate: $validated['billing_date'] ?? null,
            customer: $customer,
            returnUrl: $validated['return_url'] ?? null,
            cancelUrl: $validated['cancel_url'] ?? null,
            notifyUrl: $validated['notify_url'] ?? null,
        );

        $formData = PayFast::buildSubscriptionFormData($subscriptionData);

        return response()->json([
            'success' => true,
            'type' => 'redirect',
            'process_url' => PayFast::getProcessUrl(),
            'form_data' => $formData,
        ]);
    }

    /**
     * Fetch a transaction by PayFast payment ID.
     */
    public function transaction(string $id): JsonResponse
    {
        try {
            $result = PayFast::fetchTransaction($id);

            return response()->json([
                'success' => true,
                'transaction' => $result->toArray(),
            ]);
        } catch (ApiException $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], $e->getCode() ?: 500);
        }
    }

    /**
     * Process a refund.
     */
    public function refund(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'payment_id' => 'required|string',
            'amount' => 'required|numeric|min:0.01',
            'reason' => 'nullable|string|max:255',
        ]);

        try {
            $refundData = new RefundData(
                paymentId: $validated['payment_id'],
                amount: (float) $validated['amount'],
                reason: $validated['reason'] ?? null,
            );

            $result = PayFast::refund($refundData);

            return response()->json([
                'success' => true,
                'transaction' => $result->toArray(),
            ]);
        } catch (ApiException $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], $e->getCode() ?: 500);
        }
    }

    /**
     * Fetch transaction history.
     */
    public function history(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => 'required|date',
            'to' => 'required|date|after_or_equal:from',
            'offset' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:1|max:1000',
        ]);

        try {
            $transactions = PayFast::transactionHistory(
                from: Carbon::parse($validated['from']),
                to: Carbon::parse($validated['to']),
                offset: (int) ($validated['offset'] ?? 0),
                limit: (int) ($validated['limit'] ?? 100),
            );

            return response()->json([
                'success' => true,
                'transactions' => $transactions->map(fn ($t) => $t->toArray())->values(),
            ]);
        } catch (ApiException $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], $e->getCode() ?: 500);
        }
    }
}
