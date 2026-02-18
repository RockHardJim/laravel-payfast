<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Facades;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use Tumelo\PayFast\Data\PaymentData;
use Tumelo\PayFast\Data\RefundData;
use Tumelo\PayFast\Data\SubscriptionData;
use Tumelo\PayFast\Data\TransactionResult;

/**
 * @method static \Illuminate\Http\RedirectResponse|array payment(PaymentData $data)
 * @method static array onsite(PaymentData $data)
 * @method static \Illuminate\Http\RedirectResponse|array subscription(SubscriptionData $data)
 * @method static TransactionResult refund(RefundData $data)
 * @method static TransactionResult fetchTransaction(string $id)
 * @method static Collection transactionHistory(Carbon $from, Carbon $to, int $offset = 0, int $limit = 100)
 * @method static string generateSignature(array $data)
 * @method static bool isValidSignature(array $data, string $signature)
 * @method static array buildFormData(PaymentData $data)
 * @method static array buildSubscriptionFormData(SubscriptionData $data)
 * @method static string getProcessUrl()
 *
 * @see \Tumelo\PayFast\PayFast
 */
class PayFast extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Tumelo\PayFast\PayFast::class;
    }
}
