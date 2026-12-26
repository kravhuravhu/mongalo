<?php

return [
    // Enable only after the standalone SQL table is installed and staging tests pass.
    'enabled' => (bool) env('REFUND_RECONCILIATION_ENABLED', false),
    'payfast' => [
        'merchant_id' => (string) env('PAYFAST_MERCHANT_ID', ''),
        'passphrase' => (string) env('PAYFAST_PASSPHRASE', ''),
        'sandbox' => env('PAYFAST_ENVIRONMENT', 'sandbox') !== 'live',
    ],
];
