<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Contracts;

use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Tumelo\PayFast\Data\PaymentData;
use Tumelo\PayFast\Data\RefundData;
use Tumelo\PayFast\Data\SubscriptionData;
use Tumelo\PayFast\Data\TransactionResult;

interface PaymentGateway
{
    public function payment(PaymentData $data): RedirectResponse|array;

    public function onsite(PaymentData $data): array;

    public function subscription(SubscriptionData $data): RedirectResponse|array;

    public function refund(RefundData $data): TransactionResult;

    public function fetchTransaction(string $id): TransactionResult;

    public function transactionHistory(Carbon $from, Carbon $to, int $offset = 0, int $limit = 100): Collection;

    public function generateSignature(array $data): string;

    public function isValidSignature(array $data, string $signature): bool;

    public function getProcessUrl(): string;
}
