<?php

return [
    /*
     * Your company's api_token, found under Companies > Edit in the
     * PayStream dashboard.
     */
    'api_token' => env('PAYSTREAM_API_TOKEN'),

    /*
     * The integrations API base for your PayStream instance, e.g.
     * "https://pay.example.com/api/v1/integrations". Used by PayStreamClient
     * (the partner integration API — checkout, invoice lookup).
     */
    'base_url' => env('PAYSTREAM_BASE_URL'),

    /*
     * The API root for your PayStream instance, e.g. "https://pay.example.com/api".
     * Used by PayStreamDashboardClient (the separate, user-login dashboard/mobile
     * API — company profile, invoices, payment sessions, reports). Note this is
     * a different path than base_url above, not the same value.
     */
    'dashboard_base_url' => env('PAYSTREAM_DASHBOARD_BASE_URL'),
];
