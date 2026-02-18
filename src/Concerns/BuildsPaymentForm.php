<?php

declare(strict_types=1);

namespace Tumelo\PayFast\Concerns;

use Tumelo\PayFast\Data\PaymentData;
use Tumelo\PayFast\Data\SubscriptionData;

trait BuildsPaymentForm
{
    /**
     * Generate an HTML form string for a payment.
     */
    public function toFormHtml(PaymentData|SubscriptionData $data, bool $autoSubmit = false): string
    {
        $formData = $data instanceof SubscriptionData
            ? $this->buildSubscriptionFormData($data)
            : $this->buildFormData($data);

        $processUrl = $this->getProcessUrl();

        $inputs = '';
        foreach ($formData as $name => $value) {
            $escapedName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            $escapedValue = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            $inputs .= "<input type=\"hidden\" name=\"{$escapedName}\" value=\"{$escapedValue}\">\n";
        }

        $button = $autoSubmit ? '' : '<button type="submit">Pay Now</button>';
        $script = $autoSubmit ? "<script>document.getElementById('payfast-form').submit();</script>" : '';

        return <<<HTML
        <form id="payfast-form" method="POST" action="{$processUrl}">
            {$inputs}
            {$button}
        </form>
        {$script}
        HTML;
    }
}
