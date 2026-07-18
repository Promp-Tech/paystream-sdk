<?php

return [
    /*
     * Your company's api_token, found under Companies > Edit in the
     * PayStream dashboard.
     */
    'api_token' => env('PAYSTREAM_API_TOKEN'),

    /*
     * The integrations API base for your PayStream instance, e.g.
     * "https://pay.example.com/api/v1/integrations".
     */
    'base_url' => env('PAYSTREAM_BASE_URL'),
];
