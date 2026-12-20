<?php



return [
    'base_url'           => env('PAYMOB_BASE_URL', 'https://accept.paymob.com'),
    'secret_key'         => env('PAYMOB_SECRET_KEY'),
    'public_key'         => env('PAYMOB_PUBLIC_KEY'),
    'hmac_secret'        => env('PAYMOB_HMAC_SECRET'),
    'integration_id'     => (int) env('PAYMOB_CARD_INTEGRATION_ID'),
    'currency'           => env('PAYMOB_CURRENCY', 'EGP'),
    'notification_url'   => env('PAYMOB_NOTIFICATION_URL'),
    'redirection_url'    => env('PAYMOB_REDIRECTION_URL'),
    'intent_ttl_minutes' => (int) env('PAYMOB_INTENT_TTL_MINUTES', 60),
];
