<?php

namespace WeMiscPay\Sdk\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use WeMiscPay\Sdk\DTO\CompanyProfile;
use WeMiscPay\Sdk\DTO\DashboardInvoice;
use WeMiscPay\Sdk\DTO\PaginatedResult;
use WeMiscPay\Sdk\DTO\PaymentSession;
use WeMiscPay\Sdk\Exceptions\WeMiscPayException;
use WeMiscPay\Sdk\WeMiscPayDashboardClient;
use PHPUnit\Framework\TestCase;

class WeMiscPayDashboardClientTest extends TestCase
{
    private function clientWith(MockHandler $mock): WeMiscPayDashboardClient
    {
        $guzzle = new Client(['handler' => HandlerStack::create($mock), 'http_errors' => false]);

        return new WeMiscPayDashboardClient('https://wemisc-pay.test/api', $guzzle);
    }

    public function test_login_stores_and_returns_the_token(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode(['token' => '1|abc123'])),
        ]);

        $client = $this->clientWith($mock);
        $token = $client->login('user@company.test', 'secret');

        $this->assertSame('1|abc123', $token);
        $this->assertSame('1|abc123', $client->token());
    }

    public function test_calling_an_authenticated_method_before_login_throws(): void
    {
        $client = $this->clientWith(new MockHandler([]));

        $this->expectException(WeMiscPayException::class);
        $this->expectExceptionMessage('Not authenticated');

        $client->companyProfile();
    }

    public function test_with_token_skips_login(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'data' => [
                    'id' => 1,
                    'name' => 'Nile Retail Group',
                    'balance' => '0.00',
                    'invoice_number_start' => 1000,
                    'settled_batch_number' => null,
                    'payment_profiles' => [
                        [
                            'payment_method' => 'payment_gateway',
                            'balance' => '58348.06',
                            'balance_after_commission' => '57181.10',
                            'commission_total' => '1166.96',
                            'tax_total' => '1166.96',
                            'success_count' => 14,
                            'failed_count' => 0,
                            'cancelled_count' => 1,
                            'refunded_count' => 0,
                        ],
                    ],
                ],
            ])),
        ]);

        $client = $this->clientWith($mock)->withToken('1|already-have-one');
        $profile = $client->companyProfile();

        $this->assertInstanceOf(CompanyProfile::class, $profile);
        $this->assertSame('Nile Retail Group', $profile->name);
        $this->assertCount(1, $profile->paymentProfiles);
        $this->assertSame(14, $profile->paymentProfiles[0]->successCount);
    }

    public function test_invoices_returns_a_paginated_result_of_dashboard_invoices(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'data' => [[
                    'id' => 2,
                    'uuid' => 'ffcc310a-74ce-4708-8350-abc',
                    'invoice_serial' => 'AIE-1001',
                    'company_id' => 1,
                    'bank_id' => 1,
                    'amount' => '850.50',
                    'paid_amount' => '850.50',
                    'remaining_amount' => 0,
                    'status' => 'Paid',
                    'payment_type' => 'pos',
                    'batch_number' => null,
                    'created_at' => '2026-07-10T09:12:00.000000Z',
                ]],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 20, 'total' => 1],
            ])),
        ]);

        $client = $this->clientWith($mock)->withToken('tok');
        $result = $client->invoices();

        $this->assertInstanceOf(PaginatedResult::class, $result);
        $this->assertSame(1, $result->total);
        $this->assertInstanceOf(DashboardInvoice::class, $result->items[0]);
        $this->assertTrue($result->items[0]->isPaid());
    }

    public function test_payment_sessions_returns_a_paginated_result(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'data' => [[
                    'id' => 5,
                    'invoice_id' => 2,
                    'session_id' => '7e6d3c1a-uuid',
                    'status' => 'successful',
                    'success_indicator' => 'ABCD1234EF',
                    'created_at' => '2026-07-10T09:14:02.000000Z',
                ]],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 20, 'total' => 1],
            ])),
        ]);

        $client = $this->clientWith($mock)->withToken('tok');
        $result = $client->paymentSessions();

        $this->assertInstanceOf(PaymentSession::class, $result->items[0]);
        $this->assertSame('successful', $result->items[0]->status);
    }

    public function test_reports_return_raw_decoded_arrays(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                ['company_id' => 1, 'total_paid' => '1000.00', 'year' => 2026, 'month' => 7],
            ])),
        ]);

        $client = $this->clientWith($mock)->withToken('tok');
        $rows = $client->monthlyPaidPerCompany();

        $this->assertIsArray($rows);
        $this->assertSame(1, $rows[0]['company_id']);
    }

    public function test_logout_clears_the_stored_token(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode(['message' => 'Logged out.'])),
        ]);

        $client = $this->clientWith($mock)->withToken('tok');
        $client->logout();

        $this->assertNull($client->token());
    }
}
