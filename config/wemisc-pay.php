<?php

return [
    /*
     * Your company's api_token, found under Companies > Edit in the
     * WeMiscPay dashboard.
     */
    'api_token' => env('WEMISC_PAY_API_TOKEN'),

    /*
     * The integrations API base for your WeMiscPay instance, e.g.
     * "https://pay.example.com/api/v1/integrations". Used by WeMiscPayClient
     * (the partner integration API — checkout, invoice lookup).
     */
    'base_url' => env('WEMISC_PAY_BASE_URL'),

    /*
     * The API root for your WeMiscPay instance, e.g. "https://pay.example.com/api".
     * Used by WeMiscPayDashboardClient (the separate, user-login dashboard/mobile
     * API — company profile, invoices, payment sessions, reports). Note this is
     * a different path than base_url above, not the same value.
     */
    'dashboard_base_url' => env('WEMISC_PAY_DASHBOARD_BASE_URL'),
];
