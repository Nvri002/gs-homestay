<?php

namespace App\Enums;

/**
 * Enam status pemesanan yang dipakai alur bisnis, dipetakan 1-ke-1 ke ENUM pemesanan.status
 * pada gs_homestay.sql FINAL (backing value = nilai JSON API):
 *
 *   menunggu_pembayaran      <-> 'Menunggu Pembayaran'
 *   menunggu_verifikasi      <-> 'Menunggu Verifikasi'
 *   pembayaran_ditolak       <-> 'Pembayaran Ditolak'      (ditolak Pengawas Sistem)
 *   pembayaran_terverifikasi <-> 'Pembayaran Terverifikasi'
 *   terkonfirmasi            <-> 'Terkonfirmasi'
 *   ditolak                  <-> 'Ditolak'                 (ditolak Host)
 *
 * Nilai ENUM 'Dibatalkan' tetap ada di database tetapi tidak dipakai alur bisnis.
 */
enum StatusPemesanan: string
{
    case MenungguPembayaran = 'menunggu_pembayaran';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case PembayaranDitolak = 'pembayaran_ditolak';
    case PembayaranTerverifikasi = 'pembayaran_terverifikasi';
    case Terkonfirmasi = 'terkonfirmasi';
    case Ditolak = 'ditolak';

    public function api(): string
    {
        return $this->value;
    }

    /** Nilai ENUM yang disimpan di kolom pemesanan.status */
    public function dbValue(): string
    {
        return match ($this) {
            self::MenungguPembayaran => 'Menunggu Pembayaran',
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            self::PembayaranDitolak => 'Pembayaran Ditolak',
            self::PembayaranTerverifikasi => 'Pembayaran Terverifikasi',
            self::Terkonfirmasi => 'Terkonfirmasi',
            self::Ditolak => 'Ditolak',
        };
    }

    /** Label tampilan (sama dengan nilai ENUM) */
    public function label(): string
    {
        return $this->dbValue();
    }

    /** Status API dari nilai kolom status ('Dibatalkan' / nilai tak dikenal => null) */
    public static function fromDb(?string $statusDb): ?self
    {
        foreach (self::cases() as $kasus) {
            if ($kasus->dbValue() === $statusDb) {
                return $kasus;
            }
        }

        return null;
    }

    public static function tryFromApi(?string $nilai): ?self
    {
        return self::tryFrom(strtolower(trim((string) $nilai)));
    }

    /**
     * Parse parameter ?status=a,b,c.
     * @return array{valid: self[], invalid: string[]}
     */
    public static function parseApiList(?string $csv): array
    {
        $valid = [];
        $invalid = [];
        foreach (explode(',', (string) $csv) as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }
            $kasus = self::tryFromApi($token);
            if ($kasus === null) {
                $invalid[] = $token;
            } elseif (! in_array($kasus, $valid, true)) {
                $valid[] = $kasus;
            }
        }

        return ['valid' => $valid, 'invalid' => $invalid];
    }

    /** Apakah status ini menahan/memesan kamar (kecuali batas bayar sudah lewat untuk MenungguPembayaran) */
    public function menahanKamar(): bool
    {
        return $this !== self::Ditolak;
    }

    public static function apiValues(): array
    {
        return array_map(fn (self $s) => $s->value, self::cases());
    }
}
