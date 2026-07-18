<?php

namespace PayStream\Sdk\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PayStream\Sdk\DTO\CheckoutResult;
use PayStream\Sdk\DTO\Invoice;
use PayStream\Sdk\Exceptions\ApiException;
use PayStream\Sdk\Exceptions\AuthenticationException;
use PayStream\Sdk\Exceptions\ValidationException;
use PayStream\Sdk\PayStreamClient;
use PHPUnit\Framework\TestCase;

class PayStreamClientTest extends TestCase
{
    private function clientWith(MockHandler $mock): PayStreamClient
    {
        // http_errors=false mirrors PayStreamClient's own default Guzzle
        // config — PayStreamClient::request() inspects the status code
        // itself rather than relying on Guzzle throwing on 4xx/5xx.
        $guzzle = new Client(['handler' => HandlerStack::create($mock), 'http_errors' => false]);

        return new PayStreamClient('test-token', 'https://paystream.test/api/v1/integrations', $guzzle);
    }

    public function test_checkout_returns_a_checkout_result_on_success(): void
    {
        $mock = new MockHandler([
            new Response(201, ['Content-Type' => 'application/json'], json_encode([
                'invoice_id' => 42,
                'invoice_serial' => 'AIE-8001',
                'reference' => 'order-1',
                'amount' => 250.0,
                'status' => 'Pending',
                'checkout_url' => 'https://paystream.test/pay/some-uuid',
                'expires_at' => '2026-07-18T12:00:00Z',
            ])),
        ]);

        $result = $this->clientWith($mock)->checkout(250.0, 'https://app.test/ok', 'https://app.test/fail', 'order-1');

        $this->assertInstanceOf(CheckoutResult::class, $result);
        $this->assertSame(42, $result->invoiceId);
        $this->assertSame('AIE-8001', $result->invoiceSerial);
        $this->assertSame('https://paystream.test/pay/some-uuid', $result->checkoutUrl);
    }

    public function test_checkout_throws_validation_exception_on_422(): void
    {
        $mock = new MockHandler([
            new Response(422, ['Content-Type' => 'application/json'], json_encode([
                'message' => 'The amount field is required.',
                'errors' => ['amount' => ['The amount field is required.']],
            ])),
        ]);

        $this->expectException(ValidationException::class);

        try {
            $this->clientWith($mock)->checkout(0, 'https://app.test/ok', 'https://app.test/fail');
        } catch (ValidationException $e) {
            $this->assertSame(['amount' => ['The amount field is required.']], $e->errors());
            throw $e;
        }
    }

    public function test_throws_authentication_exception_on_401(): void
    {
        $mock = new MockHandler([
            new Response(401, ['Content-Type' => 'application/json'], json_encode(['message' => 'Invalid API token.'])),
        ]);

        $this->expectException(AuthenticationException::class);

        $this->clientWith($mock)->getInvoice(1);
    }

    public function test_throws_api_exception_on_other_non_2xx(): void
    {
        $mock = new MockHandler([
            new Response(503, ['Content-Type' => 'application/json'], json_encode(['message' => 'No gateway configured.'])),
        ]);

        try {
            $this->clientWith($mock)->checkout(10, 'https://app.test/ok', 'https://app.test/fail');
            $this->fail('Expected ApiException was not thrown.');
        } catch (ApiException $e) {
            $this->assertSame(503, $e->statusCode());
            $this->assertSame('No gateway configured.', $e->getMessage());
        }
    }

    public function test_get_invoice_returns_an_invoice(): void
    {
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode([
                'invoice_id' => 42,
                'invoice_serial' => 'AIE-8001',
                'reference' => 'order-1',
                'amount' => 250.0,
                'paid_amount' => 250.0,
                'remaining_amount' => 0.0,
                'status' => 'Paid',
            ])),
        ]);

        $invoice = $this->clientWith($mock)->getInvoice(42);

        $this->assertInstanceOf(Invoice::class, $invoice);
        $this->assertTrue($invoice->isPaid());
        $this->assertSame(0.0, $invoice->remainingAmount);
    }
}
