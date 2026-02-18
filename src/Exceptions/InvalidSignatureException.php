<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Exceptions;

class InvalidSignatureException extends PayFastException
{
    public function __construct(string $message = 'Invalid PayFast signature.')
    {
        parent::__construct($message);
    }
}
