<?php

namespace WeMiscPay\Sdk\DTO;

/**
 * Response of WeMiscPayDashboardClient::companyProfile() —
 * GET /api/company/profile.
 */
final class CompanyProfile
{
    /**
     * @param PaymentProfile[] $paymentProfiles
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly float $balance,
        public readonly int $invoiceNumberStart,
        public readonly ?string $settledBatchNumber,
        public readonly array $paymentProfiles,
    ) {
    }

    /**
     * @param array<string, mixed> $data Decoded `data` object from the response.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (int) $data['id'],
            name: (string) $data['name'],
            balance: (float) $data['balance'],
            invoiceNumberStart: (int) $data['invoice_number_start'],
            settledBatchNumber: $data['settled_batch_number'] ?? null,
            paymentProfiles: array_map(
                PaymentProfile::fromArray(...),
                $data['payment_profiles'] ?? [],
            ),
        );
    }
}
