<?php

namespace PayStream\Sdk\DTO;

/**
 * Response of PayStreamClient::getInvoice() — the current state of an
 * invoice this company created.
 */
final class Invoice
{
    public function __construct(
        public readonly int $invoiceId,
        public readonly string $invoiceSerial,
        public readonly ?string $reference,
        public readonly float $amount,
        public readonly float $paidAmount,
        public readonly float $remainingAmount,
        public readonly string $status,
    ) {
    }

    public function isPaid(): bool
    {
        return $this->status === 'Paid';
    }

    /**
     * @param array<string, mixed> $data Decoded JSON body from GET /invoices/{id}.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            invoiceId: (int) $data['invoice_id'],
            invoiceSerial: (string) $data['invoice_serial'],
            reference: $data['reference'] ?? null,
            amount: (float) $data['amount'],
            paidAmount: (float) $data['paid_amount'],
            remainingAmount: (float) $data['remaining_amount'],
            status: (string) $data['status'],
        );
    }
}
