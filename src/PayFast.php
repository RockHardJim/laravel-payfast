<?php

declare(strict_types=1);

namespace Tumelo\PayFast;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Tumelo\PayFast\Api\PayFastClient;
use Tumelo\PayFast\Api\RefundApi;
use Tumelo\PayFast\Api\SubscriptionApi;
use Tumelo\PayFast\Api\TransactionApi;
use Tumelo\PayFast\Contracts\PaymentGateway;
use Tumelo\PayFast\Contracts\SignatureGenerator;
use Tumelo\PayFast\Data\PaymentData;
use Tumelo\PayFast\Data\RefundData;
use Tumelo\PayFast\Data\SubscriptionData;
use Tumelo\PayFast\Data\TransactionResult;

class PayFast implements PaymentGateway
{
    public function __construct(
        private readonly SignatureGenerator $signatureGenerator,
        private readonly PayFastClient $client,
        private readonly SubscriptionApi $subscriptionApi,
        private readonly RefundApi $refundApi,
        private readonly TransactionApi $transactionApi,
        private readonly array $config,
    ) {}

    /**
     * Initiate a redirect payment. Returns a RedirectResponse that auto-submits
     * a form to PayFast's payment page.
     */
    public function payment(PaymentData $data): RedirectResponse|array
    {
        $formData = $this->buildFormData($data);

        return new RedirectResponse(
            url: route('payfast.redirect'),
            status: 302,
            headers: ['X-PayFast-Data' => json_encode($formData)],
        );
    }

    /**
     * Initiate an onsite (embedded) payment. Returns the form data with signature
     * that can be used to trigger PayFast's onsite engine via JavaScript.
     */
    public function onsite(PaymentData $data): array
    {
        $formData = $this->buildFormData($data);

        $response = $this->client->post('/onsite/process', $formData);

        return [
            'uuid' => $response['uuid'] ?? null,
            'form_data' => $formData,
            'process_url' => $this->getProcessUrl(),
        ];
    }

    /**
     * Initiate a subscription payment via redirect.
     */
    public function subscription(SubscriptionData $data): RedirectResponse|array
    {
        $formData = $this->buildSubscriptionFormData($data);

        return new RedirectResponse(
            url: route('payfast.redirect'),
            status: 302,
            headers: ['X-PayFast-Data' => json_encode($formData)],
        );
    }

    /**
     * Process a refund via the PayFast API.
     */
    public function refund(RefundData $data): TransactionResult
    {
        return $this->refundApi->create($data);
    }

    /**
     * Fetch a single transaction by PayFast payment ID.
     */
    public function fetchTransaction(string $id): TransactionResult
    {
        return $this->transactionApi->fetch($id);
    }

    /**
     * Fetch transaction history for a date range.
     */
    public function transactionHistory(Carbon $from, Carbon $to, int $offset = 0, int $limit = 100): Collection
    {
        return $this->transactionApi->history($from, $to, $offset, $limit);
    }

    /**
     * Generate a PayFast signature for the given data array.
     */
    public function generateSignature(array $data): string
    {
        return $this->signatureGenerator->generate($data);
    }

    /**
     * Validate a PayFast signature against the given data.
     */
    public function isValidSignature(array $data, string $signature): bool
    {
        return $this->signatureGenerator->verify($data, $signature);
    }

    /**
     * Get the PayFast process URL (sandbox or production).
     */
    public function getProcessUrl(): string
    {
        $baseUrl = ($this->config['testing'] ?? true)
            ? ($this->config['urls']['sandbox'] ?? 'https://sandbox.payfast.co.za')
            : ($this->config['urls']['production'] ?? 'https://www.payfast.co.za');

        return $baseUrl . '/eng/process';
    }

    /**
     * Build the complete form data array with merchant credentials and signature.
     */
    public function buildFormData(PaymentData $data): array
    {
        $formData = [
            'merchant_id' => $this->config['merchant_id'],
            'merchant_key' => $this->config['merchant_key'],
            'return_url' => $data->returnUrl ?? $this->config['return_url'] ?? '',
            'cancel_url' => $data->cancelUrl ?? $this->config['cancel_url'] ?? '',
            'notify_url' => $data->notifyUrl ?? $this->config['notify_url'] ?? '',
            ...$data->toArray(),
        ];

        $formData['signature'] = $this->signatureGenerator->generate($formData);

        return $formData;
    }

    /**
     * Build the complete subscription form data with merchant credentials and signature.
     */
    public function buildSubscriptionFormData(SubscriptionData $data): array
    {
        $formData = [
            'merchant_id' => $this->config['merchant_id'],
            'merchant_key' => $this->config['merchant_key'],
            'return_url' => $data->returnUrl ?? $this->config['return_url'] ?? '',
            'cancel_url' => $data->cancelUrl ?? $this->config['cancel_url'] ?? '',
            'notify_url' => $data->notifyUrl ?? $this->config['notify_url'] ?? '',
            ...$data->toArray(),
        ];

        $formData['signature'] = $this->signatureGenerator->generate($formData);

        return $formData;
    }

    /**
     * Access the subscription management API directly.
     */
    public function subscriptions(): SubscriptionApi
    {
        return $this->subscriptionApi;
    }

    /**
     * Access the refund API directly.
     */
    public function refunds(): RefundApi
    {
        return $this->refundApi;
    }

    /**
     * Access the transaction API directly.
     */
    public function transactions(): TransactionApi
    {
        return $this->transactionApi;
    }
}
