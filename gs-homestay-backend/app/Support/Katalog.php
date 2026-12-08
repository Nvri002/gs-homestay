<?php

namespace App\Support;

/**
 * Nilai standar yang disepakati dengan Frontend (dipakai validasi di STEP berikutnya).
 */
final class Katalog
{
    /** Nilai room_type (disimpan huruf kecil di kamar.tipe_kamar) */
    public const ROOM_TYPES = ['standard', 'deluxe', 'family'];

    /** Nilai facilities (disimpan dipisah koma di homestay.fasilitas / kamar.fasilitas) */
    public const FACILITIES = [
        'AC', 'WiFi', 'TV', 'Kamar Mandi Dalam',
        'Parkir', 'Dapur Bersama', 'Dispenser', 'Musala',
    ];

    /** Format bukti pembayaran yang diizinkan => MIME type (format_berkas VARCHAR(10)) */
    public const PROOF_FORMATS = [
        'jpg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
    ];

    public const PROOF_MAX_KB = 2048;

    /** Foto homestay/kamar: JPG/PNG, maks 2 MB per berkas, maks 10 berkas (nama pendek => kolom foto <= 255 karakter) */
    public const FOTO_MAX_KB = 2048;

    public const FOTO_MAKS_BERKAS = 10;
}
