<?php

namespace App\Support;

/**
 * Daftar yang disimpan sebagai teks dipisah koma tanpa spasi
 * (kolom foto dan fasilitas): "h1_1.jpg,h1_2.jpg" <-> ['h1_1.jpg','h1_2.jpg'].
 * Tanpa spasi setelah koma agar FIND_IN_SET() dapat dipakai untuk filter fasilitas.
 */
final class DaftarKoma
{
    /** @return string[] */
    public static function keArray(?string $teks): array
    {
        if ($teks === null || trim($teks) === '') {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', explode(',', $teks)),
            fn (string $v) => $v !== ''
        ));
    }

    /** @param array<int,string> $daftar */
    public static function keTeks(array $daftar): ?string
    {
        $bersih = array_values(array_filter(
            array_map(fn ($v) => trim((string) $v), $daftar),
            fn (string $v) => $v !== ''
        ));

        return $bersih === [] ? null : implode(',', $bersih);
    }
}
