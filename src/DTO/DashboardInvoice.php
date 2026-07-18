<?php

namespace PayStream\Sdk\DTO;

/**
 * An invoice as returned by the dashboard/mobile API
 * (GET /api/invoices, GET /api/invoices/{id}) — a different shape than
 * DTO\Invoice (which mirrors the partner integration API's own invoice
 * response). Use this one with PayStreamDashboardClient.
 */
final class DashboardInvoice
{
    public function __construct(
        public readonly int $id,
        public readonly string $uuid,
        public readonly string $invoiceSerial,
        public readonly int $companyId,
        public readonly ?int $bankId,
        public readonly float $amount,
        public readonly float $paidAmount,
        public readonly float $remainingAmount,
        public readonly string $status,
        public readonly ?string $paymentType,
        public readonly ?string $batchNumber,
        public readonly string $createdAt,
    ) {
    }

    public function isPaid(): bool
    {
        return $this->status === 'Paid';
    }

    /**
     * @param array<string, mixed> $data Decoded `data` object from the response.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            uuid: (string) $data['uuid'],
            invoiceSerial: (string) $data['invoice_serial'],
            companyId: (int) $data['company_id'],
            bankId: isset($data['bank_id']) ? (int) $data['bank_id'] : null,
            amount: (float) $data['amount'],
            paidAmount: (float) $data['paid_amount'],
            remainingAmount: (float) $data['remaining_amount'],
            status: (string) $data['status'],
            paymentType: $data['payment_type'] ?? null,
            batchNumber: $data['batch_number'] ?? null,
            createdAt: (string) $data['created_at'],
        );
    }
}
