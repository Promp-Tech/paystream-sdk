<?php

namespace WeMiscPay\Sdk\Exceptions;

/**
 * The request body failed WeMiscPay's validation (HTTP 422).
 */
class ValidationException extends WeMiscPayException
{
    /**
     * @param array<string, array<int, string>> $errors Laravel-shaped field => [messages] map.
     */
    public function __construct(string $message, private readonly array $errors)
    {
        parent::__construct($message);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function errors(): array
    {
        return $this->errors;
    }
}
