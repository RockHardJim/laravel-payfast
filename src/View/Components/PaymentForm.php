<?php

declare(strict_types=1);

namespace Tumelo\PayFast\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\View\Component;
use Tumelo\PayFast\Data\PaymentData;
use Tumelo\PayFast\Data\SubscriptionData;
use Tumelo\PayFast\Facades\PayFast;

class PaymentForm extends Component
{
    public array $formData;

    public string $processUrl;

    public bool $onsite;

    /**
     * @param  PaymentData|SubscriptionData  $data  The payment or subscription data.
     * @param  bool  $onsite  Whether to use onsite (embedded) payment.
     * @param  string|null  $submitText  Custom submit button text.
     * @param  bool  $autoSubmit  Whether to auto-submit the form.
     */
    public function __construct(
        PaymentData|SubscriptionData $data,
        bool $onsite = false,
        public ?string $submitText = null,
        public bool $autoSubmit = false,
    ) {
        $this->onsite = $onsite;
        $this->processUrl = PayFast::getProcessUrl();

        $this->formData = $data instanceof SubscriptionData
            ? PayFast::buildSubscriptionFormData($data)
            : PayFast::buildFormData($data);
    }

    public function render(): View
    {
        if ($this->onsite) {
            return view('payfast::onsite');
        }

        return view('payfast::components.payment-form');
    }
}
