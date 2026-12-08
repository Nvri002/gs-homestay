<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Enums\StatusAktif;
use App\Models\Akun;
use Illuminate\Database\Seeder;

/**
 * 1 Pengawas Sistem (admin), 2 Host, 2 Tamu. Semua berstatus Aktif.
 * Kata sandi di bawah hanya untuk testing/demo (di-hash otomatis oleh cast 'hashed').
 */
class AkunSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            // Pengawas Sistem (role API: admin)
            ['Dewi Lestari', 'dewi.lestari@gshomestay.id', '081200000001', 'Dewi@2026', Peran::PengawasSistem],
            // Host A: 2 homestay, 5 kamar | Host B: 1 homestay
            ['Budi Santoso', 'budi.santoso@gmail.com', '085212345678', 'Budi@2026', Peran::Host],
            ['Siti Rahma', 'siti.rahma@gmail.com', '081200000002', 'Siti@2026', Peran::Host],
            // Tamu
            ['Rizka Amelia', 'rizka.amelia@gmail.com', '081234567890', 'Rizka@2026', Peran::Tamu],
            ['Ahmad Fauzi', 'ahmad.fauzi@gmail.com', '081298765432', 'Ahmad@2026', Peran::Tamu],
        ];

        foreach ($akun as [$nama, $email, $telepon, $sandi, $peran]) {
            Akun::create([
                'nama_lengkap' => $nama,
                'email' => $email,
                'nomor_telepon' => $telepon,
                'kata_sandi' => $sandi,
                'peran' => $peran,
                'status' => StatusAktif::Aktif,
            ]);
        }
    }
}
