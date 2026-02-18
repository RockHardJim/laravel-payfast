<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Api;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tumelo\PayFast\Exceptions\ApiException;

class PayFastClient
{
    private ?string $authToken = null;

    public function __construct(
        private readonly string $merchantId,
        private readonly string $merchantKey,
        private readonly string $passphrase,
        private readonly bool $testing = true,
        private readonly array $baseUrls = [],
    ) {}

    /**
     * Get the base URL for the current environment.
     */
    public function getBaseUrl(): string
    {
        return $this->testing
            ? ($this->baseUrls['sandbox'] ?? 'https://sandbox.payfast.co.za')
            : ($this->baseUrls['production'] ?? 'https://www.payfast.co.za');
    }

    /**
     * Get the API base URL.
     */
    public function getApiBaseUrl(): string
    {
        return $this->testing
            ? 'https://api.payfast.co.za/subscriptions'
            : 'https://api.payfast.co.za/subscriptions';
    }

    /**
     * Make an authenticated GET request to the PayFast API.
     *
     * @throws ApiException
     */
    public function get(string $endpoint, array $query = []): array
    {
        $response = $this->makeRequest()->get(
            $this->getBaseUrl() . $endpoint,
            $query,
        );

        return $this->handleResponse($response);
    }

    /**
     * Make an authenticated POST request to the PayFast API.
     *
     * @throws ApiException
     */
    public function post(string $endpoint, array $data = []): array
    {
        $response = $this->makeRequest()->asForm()->post(
            $this->getBaseUrl() . $endpoint,
            $data,
        );

        return $this->handleResponse($response);
    }

    /**
     * Make an authenticated PUT request to the PayFast API.
     *
     * @throws ApiException
     */
    public function put(string $endpoint, array $data = []): array
    {
        $response = $this->makeRequest()->asForm()->put(
            $this->getBaseUrl() . $endpoint,
            $data,
        );

        return $this->handleResponse($response);
    }

    /**
     * Make an authenticated PATCH request to the PayFast API.
     *
     * @throws ApiException
     */
    public function patch(string $endpoint, array $data = []): array
    {
        $response = $this->makeRequest()->asForm()->patch(
            $this->getBaseUrl() . $endpoint,
            $data,
        );

        return $this->handleResponse($response);
    }

    /**
     * Make an API request with authentication headers.
     * Uses PayFast's API authentication: merchant-id, version, timestamp, signature.
     */
    public function apiGet(string $url, array $query = []): array
    {
        $timestamp = now()->toIso8601String();

        $response = Http::withHeaders($this->buildApiHeaders($timestamp))
            ->timeout(30)
            ->retry(3, 1000)
            ->get($url, $query);

        return $this->handleResponse($response);
    }

    /**
     * Make an authenticated API POST request.
     */
    public function apiPost(string $url, array $data = []): array
    {
        $timestamp = now()->toIso8601String();

        $response = Http::withHeaders($this->buildApiHeaders($timestamp))
            ->timeout(30)
            ->retry(3, 1000)
            ->asForm()
            ->post($url, $data);

        return $this->handleResponse($response);
    }

    /**
     * Make an authenticated API PUT request.
     */
    public function apiPut(string $url, array $data = []): array
    {
        $timestamp = now()->toIso8601String();

        $response = Http::withHeaders($this->buildApiHeaders($timestamp))
            ->timeout(30)
            ->retry(3, 1000)
            ->asForm()
            ->put($url, $data);

        return $this->handleResponse($response);
    }

    /**
     * Make an authenticated API PATCH request.
     */
    public function apiPatch(string $url, array $data = []): array
    {
        $timestamp = now()->toIso8601String();

        $response = Http::withHeaders($this->buildApiHeaders($timestamp))
            ->timeout(30)
            ->retry(3, 1000)
            ->asForm()
            ->patch($url, $data);

        return $this->handleResponse($response);
    }

    /**
     * Build API authentication headers per PayFast's API specification.
     */
    private function buildApiHeaders(string $timestamp): array
    {
        $headers = [
            'merchant-id' => $this->merchantId,
            'version' => 'v1',
            'timestamp' => $timestamp,
        ];

        // Build signature from headers + passphrase
        $signatureString = implode('', [
            $this->merchantId,
            $this->passphrase,
            $timestamp,
        ]);

        $headers['signature'] = md5($signatureString);

        return $headers;
    }

    /**
     * Create a base HTTP request with retries and timeout.
     */
    private function makeRequest(): PendingRequest
    {
        return Http::timeout(30)
            ->retry(3, 1000)
            ->withHeaders([
                'merchant-id' => $this->merchantId,
            ]);
    }

    /**
     * Handle the HTTP response, throwing exceptions for errors.
     *
     * @throws ApiException
     */
    private function handleResponse(Response $response): array
    {
        if ($response->failed()) {
            throw new ApiException(
                message: 'PayFast API request failed with status ' . $response->status(),
                code: $response->status(),
                responseBody: $response->json() ?? ['body' => $response->body()],
            );
        }

        return $response->json() ?? [];
    }

    /**
     * Get the merchant ID.
     */
    public function getMerchantId(): string
    {
        return $this->merchantId;
    }

    /**
     * Check if we're in testing mode.
     */
    public function isTesting(): bool
    {
        return $this->testing;
    }
}
