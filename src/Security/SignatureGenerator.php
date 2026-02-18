<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Security;

use Tumelo\PayFast\Contracts\SignatureGenerator as SignatureGeneratorContract;

class SignatureGenerator implements SignatureGeneratorContract
{
    /**
     * PayFast requires fields in this exact order for signature calculation.
     */
    private const FIELD_ORDER = [
        'merchant_id',
        'merchant_key',
        'return_url',
        'cancel_url',
        'notify_url',
        'name_first',
        'name_last',
        'email_address',
        'cell_number',
        'm_payment_id',
        'amount',
        'item_name',
        'item_description',
        'custom_int1',
        'custom_int2',
        'custom_int3',
        'custom_int4',
        'custom_int5',
        'custom_str1',
        'custom_str2',
        'custom_str3',
        'custom_str4',
        'custom_str5',
        'email_confirmation',
        'confirmation_address',
        'payment_method',
        'subscription_type',
        'billing_date',
        'recurring_amount',
        'frequency',
        'cycles',
    ];

    public function __construct(
        private readonly string $passphrase = '',
    ) {}

    public function generate(array $data): string
    {
        $ordered = $this->orderFields($data);
        $filtered = $this->filterEmptyValues($ordered);
        $queryString = $this->buildQueryString($filtered);

        if ($this->passphrase !== '') {
            $queryString .= '&passphrase=' . urlencode($this->passphrase);
        }

        return md5($queryString);
    }

    public function verify(array $data, string $signature): bool
    {
        $dataWithoutSignature = $data;
        unset($dataWithoutSignature['signature']);

        return hash_equals($this->generate($dataWithoutSignature), $signature);
    }

    /**
     * Order the data array according to PayFast's required field order.
     * Any fields not in the predefined order are appended at the end.
     */
    private function orderFields(array $data): array
    {
        $ordered = [];

        foreach (self::FIELD_ORDER as $field) {
            if (array_key_exists($field, $data)) {
                $ordered[$field] = $data[$field];
            }
        }

        // Append any remaining fields not in the standard order
        foreach ($data as $key => $value) {
            if (! array_key_exists($key, $ordered) && $key !== 'signature') {
                $ordered[$key] = $value;
            }
        }

        return $ordered;
    }

    /**
     * Remove empty/null values and trim whitespace from all values.
     */
    private function filterEmptyValues(array $data): array
    {
        $filtered = [];

        foreach ($data as $key => $value) {
            $trimmed = trim((string) $value);
            if ($trimmed !== '') {
                $filtered[$key] = $trimmed;
            }
        }

        return $filtered;
    }

    /**
     * Build URL-encoded query string from the data array.
     */
    private function buildQueryString(array $data): string
    {
        $parts = [];

        foreach ($data as $key => $value) {
            $parts[] = $key . '=' . urlencode($value);
        }

        return implode('&', $parts);
    }
}
