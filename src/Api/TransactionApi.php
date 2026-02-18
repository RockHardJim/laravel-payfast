<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Api;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Tumelo\PayFast\Data\TransactionResult;
use Tumelo\PayFast\Exceptions\ApiException;

class TransactionApi
{
    private const API_BASE = 'https://api.payfast.co.za/transactions';

    public function __construct(
        private readonly PayFastClient $client,
    ) {}

    /**
     * Fetch a single transaction by PayFast payment ID.
     *
     * @throws ApiException
     */
    public function fetch(string $paymentId): TransactionResult
    {
        $url = self::API_BASE . '/' . $paymentId;

        $response = $this->client->apiGet($url, [
            'testing' => $this->client->isTesting(),
        ]);

        return TransactionResult::fromItn($response);
    }

    /**
     * Fetch transaction history for a date range.
     *
     * @throws ApiException
     */
    public function history(Carbon $from, Carbon $to, int $offset = 0, int $limit = 100): Collection
    {
        $url = self::API_BASE . '/history';

        $response = $this->client->apiGet($url, [
            'from' => $from->format('Y-m-d'),
            'to' => $to->format('Y-m-d'),
            'offset' => $offset,
            'limit' => $limit,
            'testing' => $this->client->isTesting(),
        ]);

        $transactions = $response['data'] ?? $response;

        if (! is_array($transactions)) {
            return collect();
        }

        return collect($transactions)->map(fn (array $item) => TransactionResult::fromItn($item));
    }

    /**
     * Fetch transactions for a specific date.
     *
     * @throws ApiException
     */
    public function daily(Carbon $date): Collection
    {
        return $this->history($date->copy()->startOfDay(), $date->copy()->endOfDay());
    }

    /**
     * Fetch transactions for a specific week.
     *
     * @throws ApiException
     */
    public function weekly(Carbon $date): Collection
    {
        return $this->history($date->copy()->startOfWeek(), $date->copy()->endOfWeek());
    }

    /**
     * Fetch transactions for a specific month.
     *
     * @throws ApiException
     */
    public function monthly(Carbon $date): Collection
    {
        return $this->history($date->copy()->startOfMonth(), $date->copy()->endOfMonth());
    }
}
