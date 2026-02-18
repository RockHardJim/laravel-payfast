<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Api;

use Tumelo\PayFast\Exceptions\ApiException;

class SubscriptionApi
{
    private const API_BASE = 'https://api.payfast.co.za/subscriptions';

    public function __construct(
        private readonly PayFastClient $client,
    ) {}

    /**
     * Fetch subscription details by token.
     *
     * @throws ApiException
     */
    public function fetch(string $token): array
    {
        $url = self::API_BASE . '/' . $token . '/fetch';

        return $this->client->apiGet($url, [
            'testing' => $this->client->isTesting(),
        ]);
    }

    /**
     * Pause a subscription for the specified number of cycles.
     *
     * @throws ApiException
     */
    public function pause(string $token, int $cycles = 1): array
    {
        $url = self::API_BASE . '/' . $token . '/pause';

        return $this->client->apiPut($url, [
            'cycles' => $cycles,
            'testing' => $this->client->isTesting(),
        ]);
    }

    /**
     * Unpause (resume) a paused subscription.
     *
     * @throws ApiException
     */
    public function unpause(string $token): array
    {
        $url = self::API_BASE . '/' . $token . '/unpause';

        return $this->client->apiPut($url, [
            'testing' => $this->client->isTesting(),
        ]);
    }

    /**
     * Cancel a subscription.
     *
     * @throws ApiException
     */
    public function cancel(string $token): array
    {
        $url = self::API_BASE . '/' . $token . '/cancel';

        return $this->client->apiPut($url, [
            'testing' => $this->client->isTesting(),
        ]);
    }

    /**
     * Update a subscription's cycle amount or frequency.
     *
     * @throws ApiException
     */
    public function update(string $token, array $data): array
    {
        $url = self::API_BASE . '/' . $token . '/update';

        return $this->client->apiPatch($url, [
            ...$data,
            'testing' => $this->client->isTesting(),
        ]);
    }

    /**
     * Create an ad hoc charge on a tokenized subscription.
     *
     * @param  string  $token  The subscription token.
     * @param  float  $amount  The amount to charge.
     * @param  string  $itemName  Description of the charge.
     * @param  string|null  $itemDescription  Optional longer description.
     *
     * @throws ApiException
     */
    public function adhocCharge(string $token, float $amount, string $itemName, ?string $itemDescription = null): array
    {
        $url = self::API_BASE . '/' . $token . '/adhoc';

        $data = [
            'amount' => number_format($amount * 100, 0, '', ''),
            'item_name' => $itemName,
            'testing' => $this->client->isTesting(),
        ];

        if ($itemDescription !== null) {
            $data['item_description'] = $itemDescription;
        }

        return $this->client->apiPost($url, $data);
    }
}
