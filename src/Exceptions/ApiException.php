<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Exceptions;

class ApiException extends PayFastException
{
    public function __construct(
        string $message = 'PayFast API request failed.',
        int $code = 0,
        public readonly ?array $responseBody = null,
    ) {
        parent::__construct($message, $code);
    }
}
