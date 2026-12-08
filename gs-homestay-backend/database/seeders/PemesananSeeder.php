<?php

namespace Database\Seeders;

use App\Models\Akun;
use App\Models\BuktiPembayaran;
use App\Models\Kamar;
use App\Models\Pemesanan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * 10 pemesanan contoh yang mencakup SEMUA status API:
 *   menunggu_pembayaran, menunggu_verifikasi, pembayaran_terverifikasi,
 *   pembayaran_ditolak, terkonfirmasi (3x, 2 di antaranya sudah lewat untuk laporan), ditolak.
 * Bukti pembayaran: 1 berkas PDF dan sisanya JPG (disk privat: payment_proofs/{kode}.{format}).
 *
 * Kode booking memakai nomor urut berjalan (0001, 0002, ...) dengan bagian tanggal = tanggal dibuat.
 * created_at diturunkan dari batas_waktu_pembayaran - 24 jam, sehingga batas = dibuat + 24 jam.
 */
class PemesananSeeder extends Seeder
{
    public function run(): void
    {
        Storage::disk(BuktiPembayaran::DISK)->deleteDirectory(BuktiPembayaran::DIR);

        $sekarang = Carbon::now();
        $hariIni = Carbon::today();

        $pengawas = Akun::where('email', 'dewi.lestari@gshomestay.id')->firstOrFail();
        $tamu = [
            'rizka' => Akun::where('email', 'rizka.amelia@gmail.com')->firstOrFail(),
            'ahmad' => Akun::where('email', 'ahmad.fauzi@gmail.com')->firstOrFail(),
        ];

        // [tamu, kamar, status, mulai(+hari dari hari ini), malam, umur(jam sejak dibuat), bukti, catatan, alasan]
        $baris = [
            ['rizka', 'Kamar Deluxe 02',    'menunggu_pembayaran',      20,   2,   2, null,  'Perkiraan tiba pukul 14.00 WIB', null],
            ['ahmad', 'Kamar Standard 01',  'menunggu_verifikasi',      10,   2,   5, 'jpg', null, null],
            ['rizka', 'Kamar Deluxe 03',    'pembayaran_terverifikasi', 14,   2,  30, 'pdf', null, null],
            ['ahmad', 'Kamar Family 04',    'pembayaran_ditolak',       30,   2,  40, 'jpg', null, 'Nominal transfer Rp500.000 tidak sesuai total tagihan Rp1.000.000'],
            ['rizka', 'Kamar Family 04',    'terkonfirmasi',             5,   2,  72, 'jpg', 'Mohon check-in lebih awal jika memungkinkan', null],
            ['ahmad', 'Kamar Deluxe 03',    'ditolak',                  40,   2,  60, 'jpg', null, 'Kamar sedang diperbaiki pada tanggal tersebut'],
            ['ahmad', 'Kamar Anggrek',      'terkonfirmasi',             8,   2,  50, 'jpg', null, null],
            ['rizka', 'Kamar Melati',       'menunggu_verifikasi',      12,   2,   3, 'jpg', null, null],
            ['rizka', 'Kamar Standard 01',  'terkonfirmasi',           -20,   2, 25 * 24, 'jpg', null, null],
            ['ahmad', 'Kamar Deluxe 02',    'terkonfirmasi',           -10,   2, 15 * 24, 'jpg', null, null],
        ];

        $kamar = Kamar::all()->keyBy('nama_kamar');

        foreach ($baris as $i => [$kunciTamu, $namaKamar, $status, $mulai, $malam, $umurJam, $format, $catatan, $alasan]) {
            $k = $kamar[$namaKamar];
            $dibuat = $sekarang->copy()->subHours($umurJam);
            $masuk = $hariIni->copy()->addDays($mulai);
            $keluar = $masuk->copy()->addDays($malam);
            $kode = Pemesanan::formatKode($dibuat, $i + 1);

            $p = new Pemesanan([
                'kode_booking' => $kode,
                'id_kamar' => $k->id_kamar,
                'id_akun' => $tamu[$kunciTamu]->id_akun,
                'tanggal_check_in' => $masuk,
                'tanggal_check_out' => $keluar,
                'jumlah_tamu' => 2,
                'catatan_khusus' => $catatan,
                'jumlah_malam' => $malam,
                'harga_per_malam' => $k->harga_per_malam,
                'total_biaya' => $k->harga_per_malam * $malam,
                'batas_waktu_pembayaran' => $dibuat->copy()->addHours(Pemesanan::BATAS_PEMBAYARAN_JAM),
            ]);

            $verifikasi = $dibuat->copy()->addHours(5);
            match ($status) {
                'menunggu_pembayaran' => $p->status = 'Menunggu Pembayaran',
                'menunggu_verifikasi' => $p->setMenungguVerifikasi(),
                'pembayaran_terverifikasi' => $p->setTerverifikasi($pengawas, $verifikasi),
                'pembayaran_ditolak' => $p->setPembayaranDitolak($pengawas, $alasan, $verifikasi),
                'terkonfirmasi' => $p->setTerverifikasi($pengawas, $verifikasi)
                    ->setTerkonfirmasi($dibuat->copy()->addHours(7)),
                'ditolak' => $p->setTerverifikasi($pengawas, $verifikasi)
                    ->setDitolakHost($alasan, $dibuat->copy()->addHours(8)),
            };
            $p->save();

            if ($format !== null) {
                $isi = file_get_contents(database_path("seeders/assets/bukti-contoh.{$format}"));
                Storage::disk(BuktiPembayaran::DISK)->put(BuktiPembayaran::pathUntuk($kode, $format), $isi);

                BuktiPembayaran::create([
                    'kode_booking' => $kode,
                    'nama_berkas' => 'bukti_transfer_'.$kunciTamu.'.'.$format,
                    'format_berkas' => $format,
                    'ukuran_berkas' => max(1, (int) ceil(strlen($isi) / 1024)), // dalam KB
                    'waktu_unggah' => $dibuat->copy()->addHour(),
                ]);
            }
        }
    }
}
