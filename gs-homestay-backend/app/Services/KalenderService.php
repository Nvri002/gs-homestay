<?php

namespace App\Services;

use App\Enums\StatusAktif;
use App\Enums\StatusPemesanan;
use App\Models\Kamar;
use App\Models\Pemesanan;
use Illuminate\Support\Carbon;

/**
 * UC-12: kalender ketersediaan per kamar untuk satu bulan.
 * Status tanggal D (check_in <= D < check_out; hari check-out kembali kosong):
 *   nonaktif : homestay atau kamar berstatus Nonaktif
 *   terpesan : ada pemesanan Terkonfirmasi
 *   ditahan  : ada pemesanan penahan lain (Menunggu Pembayaran belum lewat batas, Menunggu Verifikasi,
 *              Pembayaran Terverifikasi, Pembayaran Ditolak)
 *   tersedia : selain itu
 */
class KalenderService
{
    /**
     * @param  string  $bulan  Y-m
     * @return array{data: array<int,array<string,mixed>>, meta: array{month: string, total_rooms: int}}
     */
    public function susun(int $idHost, string $bulan, ?int $idHomestay, ?string $tipeKamar): array
    {
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay();
        $akhir = $awal->copy()->endOfMonth()->startOfDay();      // hari terakhir bulan
        $batasLuar = $akhir->copy()->addDay();                    // eksklusif

        $kamar = Kamar::query()
            ->whereHas('homestay', fn ($h) => $h->where('homestay.id_akun', $idHost))
            ->when($idHomestay !== null, fn ($q) => $q->where('kamar.id_homestay', $idHomestay))
            ->when($tipeKamar !== null, fn ($q) => $q->tipe($tipeKamar))
            ->with('homestay')
            ->orderBy('kamar.id_homestay')
            ->orderBy('kamar.nama_kamar')
            ->get();

        $pemesanan = $kamar->isEmpty() ? collect() : Pemesanan::query()
            ->menahanKamar()
            ->whereIn('pemesanan.id_kamar', $kamar->pluck('id_kamar')->all())
            ->where('pemesanan.tanggal_check_in', '<', $batasLuar->toDateString())
            ->where('pemesanan.tanggal_check_out', '>', $awal->toDateString())
            ->with('tamu')
            ->orderBy('pemesanan.kode_booking')
            ->get()
            ->groupBy('id_kamar');

        $semuaTanggal = [];
        for ($t = $awal->copy(); $t->lte($akhir); $t->addDay()) {
            $semuaTanggal[] = $t->toDateString();
        }

        $data = [];
        foreach ($kamar as $k) {
            $nonaktif = $k->status !== StatusAktif::Aktif || $k->homestay?->status !== StatusAktif::Aktif;

            $tanggal = [];
            foreach ($semuaTanggal as $d) {
                $tanggal[$d] = ['status' => $nonaktif ? 'nonaktif' : 'tersedia', 'booking_id' => null, 'booking_code' => null, 'guest_name' => null];
            }

            if (! $nonaktif) {
                foreach ($pemesanan->get($k->id_kamar, collect()) as $p) {
                    $terpesan = $p->status_enum === StatusPemesanan::Terkonfirmasi;
                    $mulai = $p->tanggal_check_in->copy()->max($awal);
                    $sampai = $p->tanggal_check_out->copy()->subDay()->min($akhir);

                    for ($t = $mulai->copy(); $t->lte($sampai); $t->addDay()) {
                        $d = $t->toDateString();
                        if (($tanggal[$d]['status'] ?? null) === 'terpesan') {
                            continue; // terpesan (terkonfirmasi) tidak ditimpa oleh penahan lain
                        }
                        if (! $terpesan && ($tanggal[$d]['status'] ?? null) === 'ditahan') {
                            continue; // penahan pertama menang
                        }
                        $tanggal[$d] = [
                            'status' => $terpesan ? 'terpesan' : 'ditahan',
                            'booking_id' => $p->kode_booking,
                            'booking_code' => $p->kode_booking,
                            'guest_name' => $p->tamu?->nama_lengkap,
                        ];
                    }
                }
            }

            $data[] = [
                'room_id' => (int) $k->id_kamar,
                'room' => $k->nama_kamar,
                'homestay_id' => (int) $k->id_homestay,
                'homestay_name' => $k->homestay?->nama,
                'room_type' => $k->tipe_kamar,
                'status' => $nonaktif ? 'nonaktif' : 'aktif',
                'dates' => $tanggal,
            ];
        }

        return ['data' => $data, 'meta' => ['month' => $bulan, 'total_rooms' => count($data)]];
    }
}
