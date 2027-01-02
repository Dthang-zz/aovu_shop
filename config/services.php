<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com'),
        'connect_timeout' => (int) env('GEMINI_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('GEMINI_TIMEOUT', 15),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'ghn' => [
        'token' => env('GHN_TOKEN'),
        'shop_id' => env('GHN_SHOP_ID'),
        'base_url' => rtrim((string) env('GHN_BASE_URL', 'https://online-gateway.ghn.vn/shiip/public-api'), '/'),
        'service_type_id' => (int) env('GHN_SERVICE_TYPE_ID', 2),
        'from_district_id' => env('GHN_FROM_DISTRICT_ID'),
        'from_ward_code' => env('GHN_FROM_WARD_CODE'),
        'from_ward_id_v2' => env('GHN_FROM_WARD_ID_V2'),
        'from_address_v2' => env('GHN_FROM_ADDRESS_V2'),
        'default_weight' => (int) env('GHN_DEFAULT_WEIGHT', 500),
        'default_length' => (int) env('GHN_DEFAULT_LENGTH', 25),
        'default_width' => (int) env('GHN_DEFAULT_WIDTH', 20),
        'default_height' => (int) env('GHN_DEFAULT_HEIGHT', 10),
        'timeout' => (int) env('GHN_TIMEOUT', 10),
    ],

    'sepay' => [
        'api_key' => env('SEPAY_API_KEY', env('SEPAY_API_TOKEN')),
        'webhook_secret' => env('SEPAY_WEBHOOK_SECRET'),
        'bank_bin' => env('SEPAY_BANK_BIN', env('AOVU_BANK_BIN')),
        'bank_account' => env('SEPAY_BANK_ACCOUNT', env('AOVU_BANK_ACCOUNT')),
        'bank_account_name' => env('SEPAY_BANK_ACCOUNT_NAME', env('AOVU_BANK_ACCOUNT_NAME')),
        'webhook_url' => env('SEPAY_WEBHOOK_URL'),
    ],

    'vnpay' => [
        'tmn_code' => env('VNPAY_TMN_CODE'),
        'hash_secret' => env('VNPAY_HASH_SECRET'),
        'url' => env('VNPAY_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
        'return_url' => env('VNPAY_RETURN_URL', rtrim((string) env('APP_URL', 'http://localhost:8000'), '/').'/checkout/vnpay/return'),
        'version' => env('VNPAY_VERSION', '2.1.0'),
        'curr_code' => env('VNPAY_CURR_CODE', 'VND'),
        'locale' => env('VNPAY_LOCALE', 'vn'),
        'expire_minutes' => (int) env('VNPAY_EXPIRE_MINUTES', 15),
    ],

    'momo' => [
        'partner_code' => env('MOMO_PARTNER_CODE'),
        'access_key' => env('MOMO_ACCESS_KEY'),
        'secret_key' => env('MOMO_SECRET_KEY'),
        'endpoint' => env('MOMO_ENDPOINT', 'https://test-payment.momo.vn/v2/gateway/api/create'),
        'redirect_url' => env('MOMO_REDIRECT_URL', rtrim((string) env('APP_URL', 'http://localhost:8000'), '/').'/checkout/momo/return'),
        'ipn_url' => env('MOMO_IPN_URL', rtrim((string) env('APP_URL', 'http://localhost:8000'), '/').'/checkout/momo/ipn'),
        'request_type' => env('MOMO_REQUEST_TYPE', 'captureWallet'),
        'timeout' => (int) env('MOMO_TIMEOUT', 15),
    ],

    'zalopay' => [
        'app_id' => env('ZALOPAY_APP_ID'),
        'key1' => env('ZALOPAY_KEY1'),
        'key2' => env('ZALOPAY_KEY2'),
        'endpoint' => env('ZALOPAY_ENDPOINT', 'https://sb-openapi.zalopay.vn/v2/create'),
        'callback_url' => env('ZALOPAY_CALLBACK_URL', rtrim((string) env('APP_URL', 'http://localhost:8000'), '/').'/checkout/zalopay/callback'),
        'redirect_url' => env('ZALOPAY_REDIRECT_URL', rtrim((string) env('APP_URL', 'http://localhost:8000'), '/').'/checkout/zalopay/return'),
        'timeout' => (int) env('ZALOPAY_TIMEOUT', 15),
    ],

];
