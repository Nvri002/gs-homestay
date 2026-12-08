<?php

/*
 | Instruksi pembayaran SIMULASI (tidak di-hardcode di Frontend).
 | Dikirim pada BookingResource sebagai payment_instruction { bank, account_number, account_name }.
 | Dapat diganti lewat .env: PAYMENT_BANK, PAYMENT_ACCOUNT_NUMBER, PAYMENT_ACCOUNT_NAME.
 | Setelah mengubah file ini jalankan:  php artisan config:clear
 */
return [
    'instruction' => [
        'bank' => env('PAYMENT_BANK', 'Bank BRI'),
        'account_number' => (string) env('PAYMENT_ACCOUNT_NUMBER', '0123456789'), // string: angka nol di depan dipertahankan
        'account_name' => env('PAYMENT_ACCOUNT_NAME', 'GS Homestay Pekanbaru'),
    ],
];
