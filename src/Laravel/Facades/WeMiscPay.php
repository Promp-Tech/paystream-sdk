<?php

namespace WeMiscPay\Sdk\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use WeMiscPay\Sdk\WeMiscPayClient;

/**
 * @method static \WeMiscPay\Sdk\DTO\CheckoutResult checkout(float $amount, string $successUrl, string $failUrl, ?string $reference = null)
 * @method static \WeMiscPay\Sdk\DTO\Invoice getInvoice(int $invoiceId)
 *
 * @see \WeMiscPay\Sdk\WeMiscPayClient
 */
class WeMiscPay extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return WeMiscPayClient::class;
    }
}
