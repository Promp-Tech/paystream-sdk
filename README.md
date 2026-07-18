# PayStream SDK

Official PHP client for PayStream Pro. Covers both of its APIs with typed results and exceptions instead of hand-rolled HTTP calls:

- **`PayStreamClient`** — the partner integration API (`api_token`, server-to-server): create a checkout, confirm an invoice's status. This is what most integrations need.
- **`PayStreamDashboardClient`** — the dashboard/mobile API (per-user login): company profile, invoice/payment-session listing, reports. Use this to build a mobile app or an external dashboard on top of the same data a user sees when they log into PayStream Pro.

## Install

```bash
composer require paystream/sdk
```

## Partner integration — `PayStreamClient`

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

### Laravel

```
PAYSTREAM_API_TOKEN=wm_...
PAYSTREAM_BASE_URL=https://your-paystream-instance.test/api/v1/integrations
```

```php
use PayStream\Sdk\Laravel\Facades\PayStream;

$checkout = PayStream::checkout(250.00, route('orders.paid', $order), route('orders.failed', $order), (string) $order->id);

return redirect($checkout->checkoutUrl);
```

### Handling the redirect back

Once the customer finishes on `checkout_url`, PayStream redirects their browser back to your `success_url` or `fail_url` with `?invoice_id=...` appended (`&status=...` too, on the success and explicit-cancel paths — a generic failure only appends `invoice_id`).

**Don't trust those query params as proof of payment** — they're for UX (which page to show), not confirmation. Always re-check the real state server-side:

```php
$invoice = $client->getInvoice((int) $request->query('invoice_id'));

if ($invoice->isPaid()) {
    // fulfil the order
}
```

## Dashboard / mobile — `PayStreamDashboardClient`

A separate API, authenticated by logging in as a PayStream user (Sanctum token), not the company `api_token` above. A main-account user sees every company through it; everyone else sees only their own — exactly like the web dashboard.

```php
use PayStream\Sdk\PayStreamDashboardClient;

$dashboard = new PayStreamDashboardClient('https://your-paystream-instance.test/api');

$dashboard->login('you@company.test', 'your-password'); // stores the token on $dashboard for you

$profile = $dashboard->companyProfile();
echo $profile->name, ' — balance: ', $profile->balance;

foreach ($profile->paymentProfiles as $method) {
    echo "{$method->paymentMethod}: {$method->successCount} successful, {$method->commissionTotal} commission\n";
}

$page = $dashboard->invoices(); // DTO\PaginatedResult of DTO\DashboardInvoice
foreach ($page->items as $invoice) {
    echo "{$invoice->invoiceSerial}: {$invoice->status}\n";
}

$one = $dashboard->invoice(42);
$sessions = $dashboard->paymentSessions();

$rows = $dashboard->monthlyPaidPerCompany(); // raw arrays — see "Reports" below

$dashboard->logout();
```

Already have a token from a previous `login()` (e.g. you persisted it in the current user's session)? Skip logging in again:

```php
$dashboard = (new PayStreamDashboardClient($baseUrl))->withToken($storedToken);
```

### Laravel

```
PAYSTREAM_DASHBOARD_BASE_URL=https://your-paystream-instance.test/api
```

```php
use PayStream\Sdk\Laravel\Facades\PayStreamDashboard;

PayStreamDashboard::login($request->email, $request->password);
$profile = PayStreamDashboard::companyProfile();
```

Note this facade resolves a **request-scoped** instance (`Application::scoped()`, not a plain singleton) — safe under Octane/queue workers, where a plain singleton could otherwise leak one user's logged-in token into another request.

### Reports

`monthlyPaidPerCompany()`, `monthlyPaidPerBank()`, `settledPerCompany()`, `companyWithBanks()` return **plain decoded arrays**, not DTOs — each groups rows differently (by company+month, bank+month, company+batch, company+bank), so a single fixed shape doesn't fit all four honestly. Check the field names against the [in-dashboard API docs](../../resources/views/docs/integration.blade.php) `#mobile-reports` section, or just `var_dump()` a response once.

## API surface

**`PayStreamClient`** (partner integration, `api_token`):

| Method | Maps to | Returns |
|---|---|---|
| `checkout(amount, successUrl, failUrl, reference?)` | `POST /checkout` | `DTO\CheckoutResult` |
| `getInvoice(invoiceId)` | `GET /invoices/{id}` | `DTO\Invoice` |

**`PayStreamDashboardClient`** (dashboard/mobile, user login):

| Method | Maps to | Returns |
|---|---|---|
| `login(email, password)` | `POST /login` | `string` (token, also stored on the client) |
| `withToken(token)` | — | `$this`, for reusing an existing token |
| `logout()` | `POST /logout` | `void` |
| `companyProfile()` | `GET /company/profile` | `DTO\CompanyProfile` |
| `invoices(page = 1)` | `GET /invoices` | `DTO\PaginatedResult<DTO\DashboardInvoice>` |
| `invoice(invoiceId)` | `GET /invoices/{id}` | `DTO\DashboardInvoice` |
| `paymentSessions(page = 1)` | `GET /payment-sessions` | `DTO\PaginatedResult<DTO\PaymentSession>` |
| `monthlyPaidPerCompany()` | `GET /reports/monthly-paid-company` | `array` |
| `monthlyPaidPerBank()` | `GET /reports/monthly-paid-banks` | `array` |
| `settledPerCompany()` | `GET /reports/settled-per-company` | `array` |
| `companyWithBanks()` | `GET /reports/company-with-banks` | `array` |

## Exceptions

Both clients throw the same set, all extending `PayStream\Sdk\Exceptions\PayStreamException`:

- `AuthenticationException` — invalid/missing credentials (401).
- `ValidationException` — bad input (422); `->errors()` gives the field-level messages.
- `ApiException` — anything else non-2xx (404, 503, ...); `->statusCode()` / `->body()`.

`PayStreamDashboardClient` also throws a plain `PayStreamException` if you call an authenticated method before `login()`/`withToken()`.

## Testing this package

```bash
composer install
composer test
```
