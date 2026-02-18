<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tumelo\PayFast\Exceptions\InvalidSignatureException;
use Tumelo\PayFast\Exceptions\MerchantValidationException;
use Tumelo\PayFast\Security\ItnValidator;

class ValidateItnRequest
{
    public function __construct(
        private readonly ItnValidator $validator,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            if (config('payfast.itn.validate_ip', true)) {
                $this->validator->validateSourceIp($request->ip());
            }

            if (config('payfast.itn.validate_signature', true)) {
                $this->validator->validateItnSignature($request->all());
            }

            $this->validator->validateMerchantId($request->all());
        } catch (InvalidSignatureException|MerchantValidationException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 403);
        }

        return $next($request);
    }
}
