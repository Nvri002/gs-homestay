<?php

/*
 | CORS untuk Frontend Vue.js (Vite): origin http://localhost:5173 dan http://127.0.0.1:5173.
 | Hanya path api/*; autentikasi memakai Bearer Token sehingga supports_credentials = false.
 | Origin dapat diganti lewat .env:  CORS_ALLOWED_ORIGINS=https://contoh.com,http://localhost:5173
 | Setelah mengubah file ini jalankan:  php artisan config:clear
 */
return [
    'paths' => ['api/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'http://localhost:5173,http://127.0.0.1:5173'))
    ))),

    'allowed_origins_patterns' => [],

    // Authorization, Content-Type, Accept sesuai checklist; X-Requested-With ditambahkan agar
    // preflight tidak gagal bila Axios/Fetch menyertakannya.
    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'X-Requested-With'],

    // Content-Disposition agar Frontend dapat membaca nama berkas pada unduhan bukti pembayaran.
    'exposed_headers' => ['Content-Disposition'],

    'max_age' => 3600,

    'supports_credentials' => false,
];
