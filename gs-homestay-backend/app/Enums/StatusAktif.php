<?php

namespace App\Enums;

/**
 * Kolom status pada akun, homestay, dan kamar (ENUM 'Aktif','Nonaktif').
 */
enum StatusAktif: string
{
    case Aktif = 'Aktif';
    case Nonaktif = 'Nonaktif';

    /** Nilai untuk JSON API: aktif | nonaktif */
    public function api(): string
    {
        return match ($this) {
            self::Aktif => 'aktif',
            self::Nonaktif => 'nonaktif',
        };
    }

    public static function tryFromApi(?string $nilai): ?self
    {
        return match (strtolower(trim((string) $nilai))) {
            'aktif' => self::Aktif,
            'nonaktif' => self::Nonaktif,
            default => null,
        };
    }

    public static function fromApi(string $nilai): self
    {
        return self::tryFromApi($nilai)
            ?? throw new \ValueError("Status API tidak dikenal: {$nilai}");
    }

    public static function apiValues(): array
    {
        return array_map(fn (self $s) => $s->api(), self::cases());
    }
}
