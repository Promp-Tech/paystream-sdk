<?php

namespace WeMiscPay\Sdk\DTO;

/**
 * Wraps a page of results from a paginated dashboard-API list endpoint.
 */
final class PaginatedResult
{
    /**
     * @param array<int, mixed> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly int $currentPage,
        public readonly int $lastPage,
        public readonly int $perPage,
        public readonly int $total,
    ) {
    }
}
