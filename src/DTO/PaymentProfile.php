<?php

namespace WeMiscPay\Sdk\DTO;

/**
 * One payment method's running ledger for the company — a row of
 * CompanyProfile::paymentProfiles.
 */
final class PaymentProfile
{
    public function __construct(
        public readonly string $paymentMethod,
        public readonly float $balance,
        public readonly float $balanceAfterCommission,
        public readonly float $commissionTotal,
        public readonly float $taxTotal,
        public readonly int $successCount,
        public readonly int $failedCount,
        public readonly int $cancelledCount,
        public readonly int $refundedCount,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            paymentMethod: (string) $data['payment_method'],
            balance: (float) $data['balance'],
            balanceAfterCommission: (float) $data['balance_after_commission'],
            commissionTotal: (float) $data['commission_total'],
            taxTotal: (float) $data['tax_total'],
            successCount: (int) $data['success_count'],
            failedCount: (int) $data['failed_count'],
            cancelledCount: (int) $data['cancelled_count'],
            refundedCount: (int) $data['refunded_count'],
        );
    }
}
