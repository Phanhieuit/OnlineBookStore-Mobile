<?php

return [
    'momo' => [
        'enabled' => env('MOMO_ENABLED', false),
        'partner_code' => env('MOMO_PARTNER_CODE'), 'access_key' => env('MOMO_ACCESS_KEY'),
        'secret_key' => env('MOMO_SECRET_KEY'),
        'endpoint' => env('MOMO_ENDPOINT', 'https://test-payment.momo.vn/v2/gateway/api/create'),
        'redirect_url' => env('MOMO_REDIRECT_URL'), 'ipn_url' => env('MOMO_IPN_URL'),
    ],
    'vnpay' => [
        'enabled' => env('VNPAY_ENABLED', false), 'tmn_code' => env('VNPAY_TMN_CODE'),
        'hash_secret' => env('VNPAY_HASH_SECRET'),
        'endpoint' => env('VNPAY_ENDPOINT', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
        'return_url' => env('VNPAY_RETURN_URL'),
    ],
    'bank_transfer' => [
        'enabled' => env('BANK_TRANSFER_ENABLED', false),
        'bank_name' => env('BANK_NAME'), 'account_number' => env('BANK_ACCOUNT_NUMBER'),
        'account_name' => env('BANK_ACCOUNT_NAME'),
    ],
];
