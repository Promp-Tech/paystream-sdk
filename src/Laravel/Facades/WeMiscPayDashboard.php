<?php

namespace WeMiscPay\Sdk\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use WeMiscPay\Sdk\WeMiscPayDashboardClient;

/**
 * @method static string login(string $email, string $password)
 * @method static \WeMiscPay\Sdk\WeMiscPayDashboardClient withToken(string $token)
 * @method static ?string token()
 * @method static void logout()
 * @method static \WeMiscPay\Sdk\DTO\CompanyProfile companyProfile()
 * @method static \WeMiscPay\Sdk\DTO\PaginatedResult invoices(int $page = 1)
 * @method static \WeMiscPay\Sdk\DTO\DashboardInvoice invoice(int $invoiceId)
 * @method static \WeMiscPay\Sdk\DTO\PaginatedResult paymentSessions(int $page = 1)
 * @method static array monthlyPaidPerCompany()
 * @method static array monthlyPaidPerBank()
 * @method static array settledPerCompany()
 * @method static array companyWithBanks()
 *
 * @see \WeMiscPay\Sdk\WeMiscPayDashboardClient
 */
class WeMiscPayDashboard extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return WeMiscPayDashboardClient::class;
    }
}
