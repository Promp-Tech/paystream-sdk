# PayStream SDK

Official PHP client for the [PayStream Pro](../../README.md) partner integration API. Wraps `POST /checkout` and `GET /invoices/{id}` with typed results and exceptions instead of hand-rolled HTTP calls.

## Install

This package isn't published to Packagist yet — add it as a local path repository from another project:

```json
{
    "repositories": [
        { "type": "path", "url": "../payment-system/packages/paystream-sdk" }
    ],
    "require": {
        "paystream/sdk": "*"
    }
}
```

```bash
composer require paystream/sdk
```

## Plain PHP usage

```php
use PayStream\Sdk\PayStreamClient;
use PayStream\Sdk\Exceptions\ValidationException;
use PayStream\Sdk\Exceptions\ApiException;

$client = new PayStreamClient(
    apiToken: 'wm_...',                                         // Companies > Edit in the PayStream dashboard
    baseUrl: 'https://your-paystream-instance.test/api/v1/integrations',
);

try {
    $checkout = $client->checkout(
        amount: 250.00,
        successUrl: 'https://your-app.test/orders/123/paid',
        failUrl: 'https://your-app.test/orders/123/failed',
        reference: 'order-123',                                 // your own id, echoed back later
    );

    // Send the customer here — PayStream hosts the actual card entry page.
    header("Location: {$checkout->checkoutUrl}");
} catch (ValidationException $e) {
    // $e->errors() is a field => [messages] map, same shape as Laravel validation errors.
} catch (ApiException $e) {
    // e.g. 503 — no payment gateway configured on the PayStream side yet.
    // $e->statusCode(), $e->body()
}
```

## Laravel usage

The `PayStreamServiceProvider`/`PayStream` facade auto-register via Composer's package discovery. Set two env vars:

```
PAYSTREAM_API_TOKEN=wm_...
PAYSTREAM_BASE_URL=https://your-paystream-instance.test/api/v1/integrations
```

```php
use PayStream\Sdk\Laravel\Facades\PayStream;

$checkout = PayStream::checkout(250.00, route('orders.paid', $order), route('orders.failed', $order), (string) $order->id);

return redirect($checkout->checkoutUrl);
```

Optionally publish the config file to customize it further: `php artisan vendor:publish --tag=paystream-config`.

## Handling the redirect back

Once the customer finishes on `checkout_url`, PayStream redirects their browser back to your `success_url` or `fail_url` with `?invoice_id=...` appended (`&status=...` too, on the success and explicit-cancel paths — a generic failure only appends `invoice_id`).

**Don't trust those query params as proof of payment** — they're for UX (which page to show), not confirmation. Always re-check the real state server-side:

```php
$invoice = $client->getInvoice((int) $request->query('invoice_id'));

if ($invoice->isPaid()) {
    // fulfil the order
}
```

## API surface

| Method | Maps to | Returns |
|---|---|---|
| `checkout(amount, successUrl, failUrl, reference?)` | `POST /checkout` | `DTO\CheckoutResult` |
| `getInvoice(invoiceId)` | `GET /invoices/{id}` | `DTO\Invoice` |

## Exceptions

All extend `PayStream\Sdk\Exceptions\PayStreamException`:

- `AuthenticationException` — invalid/missing `api_token` (401).
- `ValidationException` — bad input (422); `->errors()` gives the field-level messages.
- `ApiException` — anything else non-2xx (404, 503, ...); `->statusCode()` / `->body()`.

## Testing this package

```bash
composer install
composer test
```
