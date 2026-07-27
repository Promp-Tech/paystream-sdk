<?php

namespace WeMiscPay\Sdk\Exceptions;

/**
 * Any other non-2xx response — e.g. a 503 when no payment gateway is
 * configured on the WeMiscPay side yet, or a 404 for an invoice that
 * doesn't belong to this company's api_token.
 */
class ApiException extends WeMiscPayException
{
    public function __construct(string $message, private readonly int $statusCode, private readonly ?array $body = null)
    {
        parent::__construct($message);
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function body(): ?array
    {
        return $this->body;
    }
}
