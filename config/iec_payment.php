<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Pengaturan Rekening Resmi & Kantor International English Course (IEC)
    |--------------------------------------------------------------------------
    | Rekening resmi diisi melalui file .env agar tidak menggunakan data contoh
    | atau nomor rekening palsu sebagai rekening aktif.
    */
    'bank' => [
        'name' => env('IEC_BANK_NAME'),
        'account_holder' => env('IEC_BANK_ACCOUNT_HOLDER'),
        'account_number' => env('IEC_BANK_ACCOUNT_NUMBER'),
    ],

    'office' => [
        'address' => env('IEC_OFFICE_ADDRESS', 'Jln. H. Agussalim No. 150, Kota Parepare, Sulawesi Selatan'),
        'hours' => env('IEC_OFFICE_HOURS', 'Senin – Sabtu, 14.30 – 20.30 WITA'),
        'whatsapp' => env('IEC_WHATSAPP_NUMBER', '6282293259049'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Sumber Tunggal Tarif Resmi IEC (Biaya Pendaftaran, Kursus/Bulan, & DP)
    |--------------------------------------------------------------------------
    | Seluruh halaman (Informasi Kelas & Biaya, Pembayaran Siswa, Verifikasi
    | Pembayaran Admin) membaca dari satu sumber konfigurasi ini.
    */
    'programs' => [
        'Children' => [
            'nama' => 'Children',
            'icon' => 'bi-people-fill',
            'biaya_pendaftaran' => 265000,
            'biaya_kursus' => 205000,
            'dp' => (int) env('IEC_DP_CHILDREN', 265000),
            'desc' => 'Program pengenalan dan penguasaan bahasa Inggris untuk anak usia sekolah dasar.',
        ],
        'Elementary' => [
            'nama' => 'Elementary',
            'icon' => 'bi-mortarboard-fill',
            'biaya_pendaftaran' => 270000,
            'biaya_kursus' => 210000,
            'dp' => (int) env('IEC_DP_ELEMENTARY', 270000),
            'desc' => 'Program dasar tata bahasa, kosakata, dan komunikasi awal untuk SMP, SMA, dan Umum.',
        ],
        'Intermediate' => [
            'nama' => 'Intermediate',
            'icon' => 'bi-graph-up-arrow',
            'biaya_pendaftaran' => 275000,
            'biaya_kursus' => 215000,
            'dp' => (int) env('IEC_DP_INTERMEDIATE', 275000),
            'desc' => 'Program tingkat menengah untuk memperdalam struktur kalimat, membaca, dan berbicara aktif.',
        ],
        'Conversation' => [
            'nama' => 'Conversation',
            'icon' => 'bi-chat-dots-fill',
            'biaya_pendaftaran' => 295000,
            'biaya_kursus' => 220000,
            'dp' => (int) env('IEC_DP_CONVERSATION', 295000),
            'desc' => 'Program fokus kelancaran percakapan aktif bahasa Inggris untuk keperluan akademik dan profesional.',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Tarif DP Resmi IEC per Jenis Kelas (kompatibilitas)
    |--------------------------------------------------------------------------
    */
    'dp_tariffs' => [
        'Children' => (int) env('IEC_DP_CHILDREN', 265000),
        'Elementary' => (int) env('IEC_DP_ELEMENTARY', 270000),
        'Intermediate' => (int) env('IEC_DP_INTERMEDIATE', 275000),
        'Conversation' => (int) env('IEC_DP_CONVERSATION', 295000),
    ],
];
