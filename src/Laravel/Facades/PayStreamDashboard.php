<?php

namespace PayStream\Sdk\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use PayStream\Sdk\PayStreamDashboardClient;

/**
 * @method static string login(string $email, string $password)
 * @method static \PayStream\Sdk\PayStreamDashboardClient withToken(string $token)
 * @method static ?string token()
 * @method static void logout()
 * @method static \PayStream\Sdk\DTO\CompanyProfile companyProfile()
 * @method static \PayStream\Sdk\DTO\PaginatedResult invoices(int $page = 1)
 * @method static \PayStream\Sdk\DTO\DashboardInvoice invoice(int $invoiceId)
 * @method static \PayStream\Sdk\DTO\PaginatedResult paymentSessions(int $page = 1)
 * @method static array monthlyPaidPerCompany()
 * @method static array monthlyPaidPerBank()
 * @method static array settledPerCompany()
 * @method static array companyWithBanks()
 *
 * @see \PayStream\Sdk\PayStreamDashboardClient
 */
class PayStreamDashboard extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return PayStreamDashboardClient::class;
    }
}
