<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Security;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tumelo\PayFast\Contracts\SignatureGenerator;
use Tumelo\PayFast\Exceptions\InvalidSignatureException;
use Tumelo\PayFast\Exceptions\MerchantValidationException;

class ItnValidator
{
    public function __construct(
        private readonly SignatureGenerator $signatureGenerator,
        private readonly string $merchantId,
        private readonly bool $validateIp = true,
        private readonly array $allowedIps = [],
        private readonly bool $validateSignature = true,
        private readonly bool $testing = false,
    ) {}

    /**
     * Run the full ITN validation pipeline.
     *
     * @throws InvalidSignatureException
     * @throws MerchantValidationException
     */
    public function validate(Request $request, ?float $expectedAmount = null): array
    {
        $data = $request->all();

        if ($this->validateIp) {
            $this->validateSourceIp($request->ip());
        }

        if ($this->validateSignature) {
            $this->validateItnSignature($data);
        }

        $this->validateMerchantId($data);

        if ($expectedAmount !== null) {
            $this->validateAmount($data, $expectedAmount);
        }

        $this->confirmWithPayFast($data);

        return $data;
    }

    /**
     * Validate that the request originates from a known PayFast IP.
     */
    public function validateSourceIp(?string $ip): void
    {
        if ($ip === null) {
            throw new MerchantValidationException('No IP address provided.');
        }

        foreach ($this->allowedIps as $range) {
            if ($this->ipInRange($ip, $range)) {
                return;
            }
        }

        throw new MerchantValidationException(
            "Request IP [{$ip}] is not in the list of allowed PayFast IPs."
        );
    }

    /**
     * Validate the signature from the ITN POST data.
     */
    public function validateItnSignature(array $data): void
    {
        $signature = $data['signature'] ?? '';

        if ($signature === '') {
            throw new InvalidSignatureException('No signature provided in ITN data.');
        }

        if (! $this->signatureGenerator->verify($data, $signature)) {
            throw new InvalidSignatureException('ITN signature verification failed.');
        }
    }

    /**
     * Validate that the merchant ID in the ITN matches our config.
     */
    public function validateMerchantId(array $data): void
    {
        $itnMerchantId = $data['merchant_id'] ?? '';

        if ($itnMerchantId !== $this->merchantId) {
            throw new MerchantValidationException(
                "Merchant ID mismatch. Expected [{$this->merchantId}], got [{$itnMerchantId}]."
            );
        }
    }

    /**
     * Validate that the gross amount matches what we expected.
     */
    public function validateAmount(array $data, float $expectedAmount): void
    {
        $grossAmount = (float) ($data['amount_gross'] ?? 0);
        $expected = round($expectedAmount, 2);
        $actual = round($grossAmount, 2);

        if (abs($expected - $actual) > 0.015) {
            throw new MerchantValidationException(
                "Amount mismatch. Expected [{$expected}], got [{$actual}]."
            );
        }
    }

    /**
     * Confirm the transaction with PayFast's server.
     */
    public function confirmWithPayFast(array $data): void
    {
        $baseUrl = $this->testing
            ? 'https://sandbox.payfast.co.za'
            : 'https://www.payfast.co.za';

        $response = Http::asForm()
            ->timeout(30)
            ->post("{$baseUrl}/eng/query/validate", $data);

        if (! $response->successful() || trim($response->body()) !== 'VALID') {
            throw new MerchantValidationException(
                'PayFast server confirmation failed. Response: ' . $response->body()
            );
        }
    }

    /**
     * Check if an IP address falls within a CIDR range.
     */
    private function ipInRange(string $ip, string $range): bool
    {
        if (! str_contains($range, '/')) {
            return $ip === $range;
        }

        [$subnet, $bits] = explode('/', $range);

        $ipLong = ip2long($ip);
        $subnetLong = ip2long($subnet);
        $mask = -1 << (32 - (int) $bits);

        return ($ipLong & $mask) === ($subnetLong & $mask);
    }
}
