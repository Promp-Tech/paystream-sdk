<?php

namespace PayStream\Sdk\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use PayStream\Sdk\PayStreamClient;

/**
 * @method static \PayStream\Sdk\DTO\CheckoutResult checkout(float $amount, string $successUrl, string $failUrl, ?string $reference = null)
 * @method static \PayStream\Sdk\DTO\Invoice getInvoice(int $invoiceId)
 *
 * @see \PayStream\Sdk\PayStreamClient
 */
class PayStream extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PayStreamClient::class;
    }
}
