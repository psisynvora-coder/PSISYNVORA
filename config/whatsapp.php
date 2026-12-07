<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Fonnte WhatsApp Gateway Configuration
    |--------------------------------------------------------------------------
    */
    'fonnte_token' => env('FONNTE_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | Meta WhatsApp Business Platform Cloud API Configuration
    |--------------------------------------------------------------------------
    | Seluruh kredensial wajib disimpan pada environment (.env) dan tidak
    | boleh ditampilkan di frontend, dikirim ke Git, atau dicatat ke log.
    */
    'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
    'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
    'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
    'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
    'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
    'app_secret' => env('WHATSAPP_APP_SECRET'),
    'timeout' => (int) env('WHATSAPP_TIMEOUT', 15),

    /*
    |--------------------------------------------------------------------------
    | Template Resmi Meta (opsional untuk pengiriman di luar jendela 24 jam)
    |--------------------------------------------------------------------------
    */
    'templates' => [
        'penempatan_kelas' => env('WHATSAPP_TEMPLATE_PENEMPATAN'),
        'konfirmasi_keikutsertaan' => env('WHATSAPP_TEMPLATE_KONFIRMASI'),
        'language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'id'),
    ],
];
