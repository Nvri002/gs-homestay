<?php

namespace App\Services;

use App\Enums\StatusAktif;
use App\Http\Resources\BookingResource;
use App\Models\Akun;
use App\Models\Kamar;
use App\Models\Pemesanan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * UC-06 Pesan Kamar: pemeriksaan (preview) dan pembuatan pemesanan yang aman dari double-booking.
 *
 * Pengamanan pembuatan pemesanan:
 *  1. GET_LOCK('gsh:kode_booking')  : nomor urut kode booking dibuat satu per satu (global, tanpa kembar).
 *  2. DB::transaction + lockForUpdate pada baris kamar: dua Tamu yang memesan kamar yang sama diurutkan;
 *     yang kedua melihat pemesanan yang pertama dan ditolak 409.
 *  3. Pengecekan ulang status aktif, kapasitas, dan bentrok jadwal DI DALAM transaksi.
 */
class BookingService
{
    private const KUNCI_KODE = 'gsh:kode_booking';

    public function __construct(private AvailabilityService $ketersediaan)
    {
    }

    /**
     * Periksa permintaan pemesanan. $kunci = true berarti dijalankan dalam transaksi pembuatan (kunci baris).
     *
     * @return array{kamar: Kamar, masuk: Carbon, keluar: Carbon, malam: int, harga: int, total: int}
     */
    public function periksa(int $idKamar, string $checkIn, string $checkOut, int $jumlahTamu, bool $kunci, string $pesanBentrok): array
    {
        [$masuk, $keluar, $malam] = AvailabilityService::rentang($checkIn, $checkOut);

        $kamar = Kamar::query()
            ->where('kamar.id_kamar', $idKamar)
            ->when($kunci, fn ($q) => $q->lockForUpdate())
            ->first();

        if ($kamar === null) {
            throw ValidationException::withMessages(['room_id' => ['Kamar tidak ditemukan.']]);
        }

        $kamar->load('homestay'); // dibaca SETELAH baris kamar terkunci

        if ($kamar->status !== StatusAktif::Aktif || $kamar->homestay?->status !== StatusAktif::Aktif) {
            abort(409, 'Kamar tidak tersedia untuk dipesan.');
        }

        if ($jumlahTamu > (int) $kamar->kapasitas) {
            throw ValidationException::withMessages([
                'guest_count' => ["Jumlah tamu melebihi kapasitas kamar (maksimal {$kamar->kapasitas} tamu)."],
            ]);
        }

        $bentrok = Pemesanan::query()
            ->menahanKamar()
            ->bentrokTanggal($masuk, $keluar)
            ->where('pemesanan.id_kamar', $kamar->id_kamar);

        $adaBentrok = $kunci
            ? $bentrok->lockForUpdate()->limit(1)->first() !== null
            : $bentrok->exists();

        if ($adaBentrok) {
            abort(409, $pesanBentrok);
        }

        $harga = (int) $kamar->harga_per_malam;

        return [
            'kamar' => $kamar,
            'masuk' => $masuk,
            'keluar' => $keluar,
            'malam' => $malam,
            'harga' => $harga,
            'total' => $harga * $malam,
        ];
    }

    /** Data ringkasan (tanpa menulis ke database) untuk POST /bookings/preview */
    public function ringkasan(array $data): array
    {
        $hasil = $this->periksa(
            (int) $data['room_id'], $data['check_in'], $data['check_out'], (int) $data['guest_count'],
            false, 'Kamar tidak tersedia pada tanggal yang dipilih.'
        );

        $kamar = $hasil['kamar'];

        return [
            'homestay' => [
                'id' => (int) $kamar->homestay->id_homestay,
                'name' => $kamar->homestay->nama,
                'address' => $kamar->homestay->alamat,
            ],
            'room' => [
                'id' => (int) $kamar->id_kamar,
                'name' => $kamar->nama_kamar,
                'room_type' => $kamar->tipe_kamar,
                'capacity' => (int) $kamar->kapasitas,
            ],
            'check_in' => $hasil['masuk']->toDateString(),
            'check_out' => $hasil['keluar']->toDateString(),
            'nights' => $hasil['malam'],
            'guest_count' => (int) $data['guest_count'],
            'notes' => self::bersihkan($data['notes'] ?? null),
            'price_per_night' => $hasil['harga'],
            'total_price' => $hasil['total'],
        ];
    }

    /** Buat pemesanan: status 'Menunggu Pembayaran', batas bayar = sekarang + 24 jam, harga di-snapshot. */
    public function buat(Akun $tamu, array $data): Pemesanan
    {
        $dapat = (int) (DB::selectOne('SELECT GET_LOCK(?, 10) AS ok', [self::KUNCI_KODE])->ok ?? 0);
        if ($dapat !== 1) {
            abort(503, 'Sistem sedang sibuk. Silakan coba lagi.');
        }

        try {
            return DB::transaction(function () use ($tamu, $data) {
                $hasil = $this->periksa(
                    (int) $data['room_id'], $data['check_in'], $data['check_out'], (int) $data['guest_count'],
                    true, 'Kamar baru saja dipesan Tamu lain.'
                );

                $sekarang = now();

                $pemesanan = Pemesanan::create([
                    'kode_booking' => $this->kodeBerikutnya($sekarang),
                    'id_kamar' => $hasil['kamar']->id_kamar,
                    'id_akun' => $tamu->id_akun,
                    'id_pemverifikasi' => null,
                    'tanggal_check_in' => $hasil['masuk'],
                    'tanggal_check_out' => $hasil['keluar'],
                    'jumlah_tamu' => (int) $data['guest_count'],
                    'catatan_khusus' => self::bersihkan($data['notes'] ?? null),
                    'jumlah_malam' => $hasil['malam'],
                    'harga_per_malam' => $hasil['harga'],          // snapshot harga saat dipesan
                    'total_biaya' => $hasil['total'],
                    'status' => 'Menunggu Pembayaran',
                    'batas_waktu_pembayaran' => $sekarang->copy()->addHours(Pemesanan::BATAS_PEMBAYARAN_JAM),
                ]);

                return $pemesanan->load(BookingResource::RELASI);
            });
        } finally {
            DB::selectOne('SELECT RELEASE_LOCK(?) AS lepas', [self::KUNCI_KODE]);
        }
    }

    /**
     * GSH-YYYYMMDD-XXXX: tanggal = hari dibuat, XXXX = nomor urut berjalan GLOBAL (angka terbesar + 1).
     * Hanya boleh dipanggil saat GET_LOCK sedang dipegang.
     */
    private function kodeBerikutnya(Carbon $sekarang): string
    {
        $terbesar = (int) DB::table('pemesanan')
            ->selectRaw('MAX(CAST(SUBSTRING(kode_booking, 14) AS UNSIGNED)) AS terbesar')
            ->value('terbesar');

        return Pemesanan::formatKode($sekarang, $terbesar + 1);
    }

    private static function bersihkan(?string $teks): ?string
    {
        $teks = $teks === null ? null : trim($teks);

        return $teks === '' ? null : $teks;
    }
}
