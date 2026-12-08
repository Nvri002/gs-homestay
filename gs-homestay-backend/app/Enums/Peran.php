<?php

namespace App\Enums;

/**
 * Kolom akun.peran (ENUM 'Tamu','Host','Pengawas Sistem').
 * Nilai backing = nilai ENUM di MySQL; api() = nilai untuk JSON API.
 */
enum Peran: string
{
    case Tamu = 'Tamu';
    case Host = 'Host';
    case PengawasSistem = 'Pengawas Sistem';

    /** Nilai untuk JSON API: tamu | host | admin */
    public function api(): string
    {
        return match ($this) {
            self::Tamu => 'tamu',
            self::Host => 'host',
            self::PengawasSistem => 'admin',
        };
    }

    public static function tryFromApi(?string $nilai): ?self
    {
        return match (strtolower(trim((string) $nilai))) {
            'tamu' => self::Tamu,
            'host' => self::Host,
            'admin' => self::PengawasSistem,
            default => null,
        };
    }

    public static function fromApi(string $nilai): self
    {
        return self::tryFromApi($nilai)
            ?? throw new \ValueError("Peran API tidak dikenal: {$nilai}");
    }

    /** @return string[] ['tamu','host','admin'] */
    public static function apiValues(): array
    {
        return array_map(fn (self $p) => $p->api(), self::cases());
    }
}
