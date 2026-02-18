<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Contracts;

interface SignatureGenerator
{
    /**
     * Generate an MD5 signature for the given payment data.
     *
     * @param  array<string, string>  $data  Payment parameters in any order.
     * @return string  Lowercase MD5 hash.
     */
    public function generate(array $data): string;

    /**
     * Validate that the given signature matches the expected hash for the data.
     */
    public function verify(array $data, string $signature): bool;
}
