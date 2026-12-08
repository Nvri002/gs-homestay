<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Jalankan dengan:  php artisan migrate:fresh --seed
 * (seeder membuat ulang data & berkas contoh; jangan dijalankan dua kali tanpa migrate:fresh)
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AkunSeeder::class,
            HomestaySeeder::class,
            PemesananSeeder::class,
        ]);
    }
}
