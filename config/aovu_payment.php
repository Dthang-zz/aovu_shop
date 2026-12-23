<?php

return [
    'bank_transfer' => [
        'bank_name' => env('AOVU_BANK_NAME') ?: 'MB Bank (Ngân hàng Quân Đội)',
        'bank_bin' => env('AOVU_BANK_BIN') ?: '970422',
        'account_number' => env('AOVU_BANK_ACCOUNT') ?: '0975204582',
        'account_name' => env('AOVU_BANK_ACCOUNT_NAME') ?: 'NGUYEN DUC THANH',
        'qr_template' => env('AOVU_BANK_QR_TEMPLATE') ?: 'compact2',
        'qr_image' => '/images/payment-qr.jpg',
    ],
];
