<?php

namespace App\Services;

use App\Enums\StatusAktif;
use App\Models\Kamar;
use App\Models\Pemesanan;
use Illuminate\Support\Carbon;

/**
 * Logika ketersediaan kamar (UC-05) yang dipakai pencarian, detail homestay, dan cek ketersediaan.
 * Aturan: kamar & homestay Aktif, kapasitas cukup, dan tidak bertabrakan dengan pemesanan yang
 * menahan kamar (scope Pemesanan::menahanKamar + bentrokTanggal; hari check-out kembali kosong).
 */
class AvailabilityService
{
    /**
     * @param  string  $checkIn   Y-m-d
     * @param  string  $checkOut  Y-m-d
     * @return array{0: Carbon, 1: Carbon, 2: int} [masuk, keluar, jumlah malam]
     */
    public static function rentang(string $checkIn, string $checkOut): array
    {
        $masuk = Carbon::createFromFormat('Y-m-d', $checkIn)->startOfDay();
        $keluar = Carbon::createFromFormat('Y-m-d', $checkOut)->startOfDay();

        return [$masuk, $keluar, (int) round($masuk->diffInDays($keluar, true))];
    }

    /**
     * Dari daftar id kamar, ambil yang bertabrakan pada rentang tanggal.
     *
     * @param  int[]  $idKamar
     * @return int[]
     */
    public function idKamarBentrok(array $idKamar, Carbon $masuk, Carbon $keluar): array
    {
        if ($idKamar === []) {
            return [];
        }

        return Pemesanan::query()
            ->menahanKamar()
            ->bentrokTanggal($masuk, $keluar)
            ->whereIn('id_kamar', $idKamar)
            ->pluck('id_kamar')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Nilai satu kamar. Relasi homestay harus sudah termuat (atau akan dimuat otomatis).
     *
     * @return array{is_available: bool, reason: ?string}
     */
    public function nilai(Kamar $kamar, ?int $jumlahTamu, bool $bentrok): array
    {
        $homestay = $kamar->homestay;

        if ($homestay === null || $homestay->status !== StatusAktif::Aktif) {
            return ['is_available' => false, 'reason' => 'Homestay tidak aktif.'];
        }
        if ($kamar->status !== StatusAktif::Aktif) {
            return ['is_available' => false, 'reason' => 'Kamar tidak aktif.'];
        }
        if ($jumlahTamu !== null && $jumlahTamu > $kamar->kapasitas) {
            return ['is_available' => false, 'reason' => "Kapasitas kamar maksimal {$kamar->kapasitas} tamu."];
        }
        if ($bentrok) {
            return ['is_available' => false, 'reason' => 'Kamar sudah dipesan pada tanggal tersebut.'];
        }

        return ['is_available' => true, 'reason' => null];
    }
}
