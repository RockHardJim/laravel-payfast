<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Api;

use Tumelo\PayFast\Data\RefundData;
use Tumelo\PayFast\Data\TransactionResult;
use Tumelo\PayFast\Enums\PaymentStatus;
use Tumelo\PayFast\Events\RefundProcessed;
use Tumelo\PayFast\Exceptions\ApiException;

class RefundApi
{
    private const API_BASE = 'https://api.payfast.co.za/refunds';

    public function __construct(
        private readonly PayFastClient $client,
    ) {}

    /**
     * Create a refund for a transaction.
     *
     * @throws ApiException
     */
    public function create(RefundData $data): TransactionResult
    {
        $url = self::API_BASE . '/' . $data->paymentId;

        $response = $this->client->apiPost($url, [
            ...$data->toArray(),
            'testing' => $this->client->isTesting(),
        ]);

        RefundProcessed::dispatch(
            $data->paymentId,
            $data->amount,
            $response,
        );

        return new TransactionResult(
            merchantPaymentId: $response['m_payment_id'] ?? '',
            payFastPaymentId: $data->paymentId,
            status: PaymentStatus::tryFrom($response['payment_status'] ?? '') ?? PaymentStatus::COMPLETE,
            amountGross: (string) ($response['amount_gross'] ?? $data->amount),
            amountFee: (string) ($response['amount_fee'] ?? '0.00'),
            amountNet: (string) ($response['amount_net'] ?? '0.00'),
            itemName: $response['item_name'] ?? 'Refund',
            raw: $response,
        );
    }

    /**
     * Fetch refund details.
     *
     * @throws ApiException
     */
    public function fetch(string $paymentId): array
    {
        $url = self::API_BASE . '/' . $paymentId;

        return $this->client->apiGet($url, [
            'testing' => $this->client->isTesting(),
        ]);
    }
}
