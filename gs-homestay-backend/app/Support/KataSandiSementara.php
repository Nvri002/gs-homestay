<?php

namespace App\Support;

/**
 * Pembuat kata sandi sementara (reset oleh Pengawas Sistem).
 * Panjang default 10, memuat huruf besar, huruf kecil, dan angka; karakter yang mudah
 * tertukar (0/O, 1/l/I) tidak dipakai agar mudah disampaikan secara lisan.
 */
final class KataSandiSementara
{
    private const BESAR = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const KECIL = 'abcdefghijkmnpqrstuvwxyz';

    private const ANGKA = '23456789';

    public static function buat(int $panjang = 10): string
    {
        $panjang = max(8, $panjang);
        $semua = self::BESAR.self::KECIL.self::ANGKA;

        // minimal satu karakter dari tiap golongan
        $karakter = [
            self::ambil(self::BESAR),
            self::ambil(self::KECIL),
            self::ambil(self::ANGKA),
        ];
        while (count($karakter) < $panjang) {
            $karakter[] = self::ambil($semua);
        }

        // acak urutan (Fisher-Yates dengan random_int)
        for ($i = count($karakter) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$karakter[$i], $karakter[$j]] = [$karakter[$j], $karakter[$i]];
        }

        return implode('', $karakter);
    }

    private static function ambil(string $himpunan): string
    {
        return $himpunan[random_int(0, strlen($himpunan) - 1)];
    }
}
