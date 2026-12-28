<?php

declare(strict_types=1);

return [
    'environment' => env('MPESA_ENVIRONMENT', 'sandbox'),

    'urls' => [
        'sandbox' => env('MPESA_SANDBOX_URL', 'https://sandbox.safaricom.co.ke'),
        'live' => env('MPESA_LIVE_URL', 'https://api.safaricom.co.ke'),
    ],

    'endpoints' => [
        'access_token' => env('MPESA_ACCESS_TOKEN', 'oauth/v1/generate?grant_type=client_credentials'),
        'account_balance' => env('MPESA_ACCOUNT_BALANCE_ENDPOINT', 'mpesa/accountbalance/v1/query'),
        'transaction_status' => env('MPESA_TRANSACTION_STATUS', 'mpesa/transactionstatus/v1/query'),
        'c2b_register_url' => env('MPESA_C2B_REGISTER_URL_ENDPOINT', 'mpesa/c2b/v2/registerurl'),
        'business_buy_goods' => env('MPESA_BUSINESS_BUY_GOODS', 'mpesa/b2b/v1/paymentrequest'),
        'b2b_express_checkout' => env('MPESA_B2B_EXPRESS_ENDPOINT', 'v1/ussdpush/get-msisdn'),
        'business_pay_bill' => env('MPESA_BUSINESS_PAY_BILL', 'mpesa/b2b/v1/paymentrequest'),
        'mpesa_express' => env('MPESA_EXPRESS_ENDPOINT', 'mpesa/stkpush/v1/processrequest'),
        'stk_query' => env('MPESA_EXPRESS_QUERY_ENDPOINT', 'mpesa/stkpushquery/v1/query'),
        'dynamic_qr' => env('MPESA_DYNAMIC_QR_ENDPOINT', 'mpesa/qrcode/v1/generate'),
        'tax_remittance' => env('MPESA_TAX_REMITTANCE', 'mpesa/b2b/v1/remittax'),
        'reversal' => env('MPESA_REVERSAL_ENDPOINT', 'mpesa/reversal/v1/request'),
        'b2c' => env('MPESA_B2C_ENDPOINT', 'mpesa/b2c/v1/paymentrequest'),
        'b2c_pochi' => env('MPESA_B2C_POCHI_ENDPOINT', 'mpesa/b2pochi/v1/paymentrequest'),
        'b2c_top_up' => env('MPESA_B2C_TOP_UP_ENDPOINT', 'mpesa/b2b/v1/paymentrequest'),
        'standing_order' => env('MPESA_STANDING_ORDER_ENDPOINT', 'standingorder/v1/createStandingOrderExternal'),
        'bonga' => env('MPESA_BONGA_ENDPOINT', 'lipa/na/bonga/v2/api/v1/merchant-redemptions/initiate'),
        'bonga_points' => env('MPESA_BONGA_POINTS_ENDPOINT', 'lipa/na/bonga/v2/api/v2/calculator/amount'),
        'pull_register' => env('MPESA_PULL_REGISTER_ENDPOINT', 'pulltransactions/v1/register'),
        'pull_query' => env('MPESA_PULL_QUERY_ENDPOINT', 'pulltransactions/v1/query'),
        'bill_manager' => env('MPESA_BILL_MANAGER_ENDPOINT', 'v1/billmanager-invoice'),
        'lookup_business' => env('MPESA_LOOKUP_BUSINESS_ENDPOINT', 'sfcverify/v1/query/info'),
        'lookup_customer' => env('MPESA_LOOKUP_CUSTOMER_ENDPOINT', 'mpesa/b2c/hakikisha/v1/hakikisha'),
        'lookup_id' => env('MPESA_LOOKUP_ID_ENDPOINT', 'v1/KYC-validation/validateID'),
        'lookup_sim_swap' => env('MPESA_LOOKUP_SIM_SWAP_ENDPOINT', 'imsi/v2/checkATI'),
        'lookup_registration' => env('MPESA_LOOKUP_REGISTRATION_ENDPOINT', 'registration/lookup/v1/checkATI'),
    ],

    'drivers' => [
        'default' => [
            'initiator_name' => env('MPESA_INITIATOR_NAME', ''),
            'passkey' => env('MPESA_PASSKEY', ''),

            'security_credential' => env('MPESA_SECURITY_CREDENTIAL', ''),

            'shortcodes' => [
                'business' => env('MPESA_BUSINESS_SHORTCODE', ''),
                'payment' => env('MPESA_PAYMENT_SHORTCODE', ''),
            ],

            'key_pairs' => [
                'consumer' => [
                    'key' => env('MPESA_CONSUMER_KEY', ''),
                    'secret' => env('MPESA_CONSUMER_SECRET', ''),
                ],
                'payment' => [
                    'key' => env('MPESA_PAYMENT_CONSUMER_KEY', ''),
                    'secret' => env('MPESA_PAYMENT_CONSUMER_SECRET', ''),
                ],
            ],

            'callbacks' => [
                'default' => env('MPESA_DEFAULT_CALLBACK', ''),
                'default_timeout_url' => env('MPESA_DEFAULT_TIMEOUT_URL', ''),
            ],
        ],
    ],

    'configuration' => [
        'default_driver' => env('MPESA_DRIVER', 'default'),
        'use_whitelist' => env('USE_IP_WHITELIST', true),
    ],

    'http' => [
        'connect_timeout' => env('MPESA_CONNECT_TIMEOUT', 10),
        'timeout' => env('MPESA_TIMEOUT', 30),
    ],

    'cache' => [
        'enabled' => env('MPESA_CACHE_ENABLED', true),
        'prefix' => env('MPESA_CACHE_PREFIX', 'mpesa_artisan_cache'),
        'ttl' => env('MPESA_CACHE_TTL', 3300),
    ],

    'whitelisted_ips' => [
        '196.201.214.200',
        '196.201.214.206',
        '196.201.213.114',
        '196.201.214.207',
        '196.201.214.208',
        '196.201.213.44',
        '196.201.212.127',
        '196.201.212.138',
        '196.201.212.129',
        '196.201.212.136',
        '196.201.212.74',
        '196.201.212.69',
    ],
];
