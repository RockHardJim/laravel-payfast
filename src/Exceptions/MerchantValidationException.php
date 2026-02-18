<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Exceptions;

class MerchantValidationException extends PayFastException
{
    public function __construct(string $message = 'Merchant validation failed.')
    {
        parent::__construct($message);
    }
}
