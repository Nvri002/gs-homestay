<?php

namespace Database\Seeders;

use App\Enums\StatusAktif;
use App\Models\Akun;
use App\Models\Homestay;
use App\Models\Kamar;
use App\Support\DaftarKoma;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Host A (Budi Santoso): GS Homestay Pekanbaru (data dari PDF skenario: 4 kamar)
 *                        + Homestay Melati Pekanbaru (disebut di skenario 9.A2, 1 kamar).
 * Host B (Siti Rahma)  : Griya Sagu Panam (dibutuhkan checklist integrasi: Host B punya 1 homestay).
 *
 * Kolom foto = nama berkas dipisah koma; berkas fisik (gambar contoh) disalin ke disk public
 * folder homestay/ dan kamar/ sehingga dapat dibuka lewat /storage/... setelah `storage:link`.
 */
class HomestaySeeder extends Seeder
{
    public function run(): void
    {
        Storage::disk('public')->deleteDirectory(Homestay::DIR_FOTO);
        Storage::disk('public')->deleteDirectory(Kamar::DIR_FOTO);

        $budi = Akun::where('email', 'budi.santoso@gmail.com')->firstOrFail();
        $siti = Akun::where('email', 'siti.rahma@gmail.com')->firstOrFail();

        $data = [
            [
                'host' => $budi,
                'homestay' => [
                    'nama' => 'GS Homestay Pekanbaru',
                    'alamat' => 'Jl. Ikhlas No.19c, Labuh Baru Timur, Kec. Payung Sekaki, Kota Pekanbaru',
                    'deskripsi' => 'Homestay dengan suasana personal dan nyaman di Pekanbaru.',
                    'fasilitas' => ['WiFi', 'Parkir', 'Dapur Bersama'],
                    'nomor_kontak' => '081234500011',
                    'foto' => ['h1_1.jpg', 'h1_2.jpg', 'h1_3.jpg', 'h1_4.jpg'],
                ],
                'kamar' => [
                    // nama, tipe, kapasitas, harga, fasilitas, foto
                    ['Kamar Standard 01', 'standard', 2, 250000, ['AC', 'Kamar Mandi Dalam'], ['k1_1.jpg']],
                    ['Kamar Deluxe 02', 'deluxe', 2, 350000, ['AC', 'WiFi', 'TV', 'Kamar Mandi Dalam'], ['k2_1.jpg', 'k2_2.jpg']],
                    ['Kamar Deluxe 03', 'deluxe', 3, 400000, ['AC', 'WiFi', 'TV'], ['k3_1.jpg']],
                    ['Kamar Family 04', 'family', 4, 500000, ['AC', 'WiFi', 'TV', 'Kamar Mandi Dalam'], ['k4_1.jpg']],
                ],
            ],
            [
                'host' => $budi,
                'homestay' => [
                    'nama' => 'Homestay Melati Pekanbaru',
                    'alamat' => 'Jl. Melati No. 7, Pekanbaru',
                    'deskripsi' => 'Homestay sederhana untuk menginap singkat.',
                    'fasilitas' => ['WiFi', 'Parkir'],
                    'nomor_kontak' => '081234500033',
                    'foto' => ['h2_1.jpg'],
                ],
                'kamar' => [
                    ['Kamar Melati 01', 'standard', 2, 200000, ['AC', 'Kamar Mandi Dalam'], ['k5_1.jpg']],
                ],
            ],
            [
                'host' => $siti,
                'homestay' => [
                    'nama' => 'Griya Sagu Panam',
                    'alamat' => 'Jl. Garuda Sakti KM 2, Pekanbaru',
                    'deskripsi' => 'Rumah dua lantai di kawasan Panam dengan suasana tenang.',
                    'fasilitas' => ['WiFi', 'AC', 'Parkir'],
                    'nomor_kontak' => '081234500044',
                    'foto' => ['h3_1.jpg', 'h3_2.jpg'],
                ],
                'kamar' => [
                    ['Kamar Melati', 'standard', 2, 200000, ['AC'], ['k6_1.jpg']],
                    ['Kamar Anggrek', 'deluxe', 3, 300000, ['AC', 'WiFi'], ['k7_1.jpg']],
                ],
            ],
        ];

        foreach ($data as $item) {
            $h = $item['homestay'];
            $homestay = Homestay::create([
                'id_akun' => $item['host']->id_akun,
                'nama' => $h['nama'],
                'alamat' => $h['alamat'],
                'deskripsi' => $h['deskripsi'],
                'fasilitas' => DaftarKoma::keTeks($h['fasilitas']),
                'nomor_kontak' => $h['nomor_kontak'],
                'foto' => DaftarKoma::keTeks($h['foto']),
                'status' => StatusAktif::Aktif,
            ]);
            $this->salinFoto(Homestay::DIR_FOTO, $h['foto'], 'foto-homestay.jpg');

            foreach ($item['kamar'] as [$nama, $tipe, $kapasitas, $harga, $fasilitas, $foto]) {
                Kamar::create([
                    'id_homestay' => $homestay->id_homestay,
                    'nama_kamar' => $nama,
                    'tipe_kamar' => $tipe,
                    'kapasitas' => $kapasitas,
                    'harga_per_malam' => $harga,
                    'fasilitas' => DaftarKoma::keTeks($fasilitas),
                    'foto' => DaftarKoma::keTeks($foto),
                    'status' => StatusAktif::Aktif,
                ]);
                $this->salinFoto(Kamar::DIR_FOTO, $foto, 'foto-kamar.jpg');
            }
        }
    }

    /** @param string[] $namaBerkas */
    private function salinFoto(string $folder, array $namaBerkas, string $aset): void
    {
        $isi = file_get_contents(database_path('seeders/assets/'.$aset));
        foreach ($namaBerkas as $nama) {
            Storage::disk('public')->put($folder.'/'.$nama, $isi);
        }
    }
}
