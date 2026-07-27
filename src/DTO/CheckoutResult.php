<?php

namespace WeMiscPay\Sdk\DTO;

/**
 * Response of WeMiscPayClient::checkout() — a freshly created invoice plus
 * the hosted checkout_url to redirect the customer's browser to.
 */
final class CheckoutResult
{
    public function __construct(
        public readonly int $invoiceId,
        public readonly string $invoiceSerial,
        public readonly ?string $reference,
        public readonly float $amount,
        public readonly string $status,
        public readonly string $checkoutUrl,
        public readonly string $expiresAt,
    ) {
    }

    /**
     * @param array<string, mixed> $data Decoded JSON body from POST /checkout.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            invoiceId: (int) $data['invoice_id'],
            invoiceSerial: (string) $data['invoice_serial'],
            reference: $data['reference'] ?? null,
            amount: (float) $data['amount'],
            status: (string) $data['status'],
            checkoutUrl: (string) $data['checkout_url'],
            expiresAt: (string) $data['expires_at'],
        );
    }
}
