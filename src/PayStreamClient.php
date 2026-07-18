<?php

namespace PayStream\Sdk;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use PayStream\Sdk\DTO\CheckoutResult;
use PayStream\Sdk\DTO\Invoice;
use PayStream\Sdk\Exceptions\ApiException;
use PayStream\Sdk\Exceptions\AuthenticationException;
use PayStream\Sdk\Exceptions\PayStreamException;
use PayStream\Sdk\Exceptions\ValidationException;

/**
 * Client for PayStream Pro's partner integration API
 * (`/api/v1/integrations/*`, Bearer api_token auth). See the package README
 * for the full checkout flow, including how to handle the customer's
 * redirect back to your success/fail URLs.
 */
final class PayStreamClient
{
    private readonly ClientInterface $http;

    /**
     * @param string $apiToken Your company's api_token (Companies > Edit in the PayStream dashboard).
     * @param string $baseUrl  Your PayStream instance's integrations API base,
     *                         e.g. "https://pay.example.com/api/v1/integrations" — no trailing slash needed.
     */
    public function __construct(string $apiToken, string $baseUrl, ?ClientInterface $httpClient = null)
    {
        $this->http = $httpClient ?? new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/',
            'headers' => [
                'Authorization' => 'Bearer ' . $apiToken,
                'Accept' => 'application/json',
            ],
            'http_errors' => false,
            'timeout' => 15,
        ]);
    }

    /**
     * Create an invoice and get back a hosted checkout link to redirect the
     * customer's browser to. Once they finish, PayStream redirects them back
     * to $successUrl or $failUrl with `?invoice_id=...` (and `status=...` on
     * the success/cancel paths) appended — treat those query params as a
     * hint only and confirm the real outcome with getInvoice().
     */
    public function checkout(float $amount, string $successUrl, string $failUrl, ?string $reference = null): CheckoutResult
    {
        $response = $this->request('POST', 'checkout', [
            'amount' => $amount,
            'reference' => $reference,
            'success_url' => $successUrl,
            'fail_url' => $failUrl,
        ]);

        return CheckoutResult::fromArray($response);
    }

    /**
     * Look up the current state of an invoice your company created.
     */
    public function getInvoice(int $invoiceId): Invoice
    {
        $response = $this->request('GET', "invoices/{$invoiceId}");

        return Invoice::fromArray($response);
    }

    /**
     * @param array<string, mixed>|null $json
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $json = null): array
    {
        try {
            $response = $this->http->request($method, $path, $json !== null ? ['json' => array_filter(
                $json,
                static fn ($value) => $value !== null,
            )] : []);
        } catch (GuzzleException $e) {
            throw new PayStreamException("Could not reach PayStream: {$e->getMessage()}", previous: $e);
        }

        $status = $response->getStatusCode();
        $body = json_decode((string) $response->getBody(), true) ?? [];

        return match (true) {
            $status >= 200 && $status < 300 => $body,
            $status === 401 => throw new AuthenticationException($body['message'] ?? 'Invalid or missing api_token.'),
            $status === 422 => throw new ValidationException($body['message'] ?? 'Validation failed.', $body['errors'] ?? []),
            default => throw new ApiException($body['message'] ?? "PayStream returned HTTP {$status}.", $status, $body),
        };
    }
}
