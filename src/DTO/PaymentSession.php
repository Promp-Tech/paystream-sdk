<?php

namespace PayStream\Sdk\DTO;

/**
 * A row from GET /api/payment-sessions.
 */
final class PaymentSession
{
    public function __construct(
        public readonly int $id,
        public readonly int $invoiceId,
        public readonly string $sessionId,
        public readonly string $status,
        public readonly ?string $successIndicator,
        public readonly string $createdAt,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            invoiceId: (int) $data['invoice_id'],
            sessionId: (string) $data['session_id'],
            status: (string) $data['status'],
            successIndicator: $data['success_indicator'] ?? null,
            createdAt: (string) $data['created_at'],
        );
    }
}
