<?php

namespace PayStream\Sdk;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use PayStream\Sdk\DTO\CompanyProfile;
use PayStream\Sdk\DTO\DashboardInvoice;
use PayStream\Sdk\DTO\PaginatedResult;
use PayStream\Sdk\DTO\PaymentSession;
use PayStream\Sdk\Exceptions\PayStreamException;
use PayStream\Sdk\Support\SendsHttpRequests;

/**
 * Client for PayStream Pro's dashboard/mobile API (`/api/*`, Sanctum
 * per-user login) — a *different* API and auth model than PayStreamClient
 * (which is the server-to-server partner integration API, authenticated
 * with a company's static api_token). Use this one to build a mobile app or
 * external dashboard on top of the same data a user sees when they log
 * into PayStream Pro: their company profile, invoices, payment sessions,
 * and reports. A main-account user sees every company; everyone else sees
 * only their own, exactly like the web dashboard.
 */
final class PayStreamDashboardClient
{
    use SendsHttpRequests;

    private ?string $token = null;

    /**
     * @param string $baseUrl Your PayStream instance's API root,
     *                        e.g. "https://pay.example.com/api" — no trailing slash needed.
     *                        Note this is different from PayStreamClient's base URL, which
     *                        points at the partner-integration path, not the API root.
     */
    public function __construct(string $baseUrl, ?ClientInterface $httpClient = null)
    {
        $this->http = $httpClient ?? new Client([
            'base_uri' => rtrim($baseUrl, '/') . '/',
            'headers' => ['Accept' => 'application/json'],
            'http_errors' => false,
            'timeout' => 15,
        ]);
    }

    /**
     * Logs in and stores the returned token for every subsequent call on
     * this instance. Returns the token too, in case you want to persist it
     * yourself (e.g. in the current user's session) and skip login() next
     * time via withToken().
     */
    public function login(string $email, string $password): string
    {
        $response = $this->request('POST', 'login', ['email' => $email, 'password' => $password]);

        return $this->token = (string) $response['token'];
    }

    /**
     * Use a token you already have (from a previous login()) instead of
     * logging in again.
     */
    public function withToken(string $token): self
    {
        $this->token = $token;

        return $this;
    }

    public function token(): ?string
    {
        return $this->token;
    }

    /**
     * Revokes the current token on the server and forgets it locally.
     */
    public function logout(): void
    {
        $this->request('POST', 'logout', headers: $this->authHeaders());

        $this->token = null;
    }

    /**
     * The logged-in user's own company, including its per-payment-method ledgers.
     */
    public function companyProfile(): CompanyProfile
    {
        $response = $this->request('GET', 'company/profile', headers: $this->authHeaders());

        return CompanyProfile::fromArray($response['data']);
    }

    public function invoices(int $page = 1): PaginatedResult
    {
        $response = $this->request('GET', "invoices?page={$page}", headers: $this->authHeaders());

        return $this->toPaginatedResult($response, DashboardInvoice::fromArray(...));
    }

    public function invoice(int $invoiceId): DashboardInvoice
    {
        $response = $this->request('GET', "invoices/{$invoiceId}", headers: $this->authHeaders());

        return DashboardInvoice::fromArray($response['data']);
    }

    public function paymentSessions(int $page = 1): PaginatedResult
    {
        $response = $this->request('GET', "payment-sessions?page={$page}", headers: $this->authHeaders());

        return $this->toPaginatedResult($response, PaymentSession::fromArray(...));
    }

    /**
     * These four report endpoints return loosely-shaped, grouped rows (by
     * company/bank/month, depending on the report) rather than a single
     * fixed structure, so — unlike everything else in the SDK — they're
     * returned as plain decoded arrays instead of DTOs.
     *
     * @return array<int, array<string, mixed>>
     */
    public function monthlyPaidPerCompany(): array
    {
        return $this->request('GET', 'reports/monthly-paid-company', headers: $this->authHeaders());
    }

    /** @return array<int, array<string, mixed>> */
    public function monthlyPaidPerBank(): array
    {
        return $this->request('GET', 'reports/monthly-paid-banks', headers: $this->authHeaders());
    }

    /** @return array<int, array<string, mixed>> */
    public function settledPerCompany(): array
    {
        return $this->request('GET', 'reports/settled-per-company', headers: $this->authHeaders());
    }

    /** @return array<int, array<string, mixed>> */
    public function companyWithBanks(): array
    {
        return $this->request('GET', 'reports/company-with-banks', headers: $this->authHeaders());
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(): array
    {
        if (! $this->token) {
            throw new PayStreamException('Not authenticated — call login() or withToken() first.');
        }

        return ['Authorization' => 'Bearer ' . $this->token];
    }

    /**
     * @param array<string, mixed> $response Laravel's standard {data, links, meta} resource-collection shape.
     */
    private function toPaginatedResult(array $response, callable $mapper): PaginatedResult
    {
        $items = array_map($mapper, $response['data'] ?? []);
        $meta = $response['meta'] ?? [];

        return new PaginatedResult(
            items: $items,
            currentPage: (int) ($meta['current_page'] ?? 1),
            lastPage: (int) ($meta['last_page'] ?? 1),
            perPage: (int) ($meta['per_page'] ?? count($items)),
            total: (int) ($meta['total'] ?? count($items)),
        );
    }
}
