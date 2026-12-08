<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Penyimpanan foto homestay/kamar di disk public dengan NAMA PENDEK
 * (mis. h12_a1b2c3.jpg, k7_x9y8z7.png) agar gabungan koma pada kolom foto <= 255 karakter.
 */
class FotoService
{
    public function __construct(private string $disk = 'public')
    {
    }

    /**
     * @param  UploadedFile[]  $berkas
     * @return string[] nama berkas yang tersimpan (urut sama dengan input)
     */
    public function simpan(array $berkas, string $folder, string $awalan): array
    {
        $nama = [];

        foreach ($berkas as $file) {
            $ekstensi = strtolower($file->guessExtension() ?: 'jpg');
            $ekstensi = $ekstensi === 'jpeg' ? 'jpg' : $ekstensi;

            do {
                $namaBaru = $awalan.'_'.Str::lower(Str::random(6)).'.'.$ekstensi;
            } while (Storage::disk($this->disk)->exists($folder.'/'.$namaBaru));

            Storage::disk($this->disk)->putFileAs($folder, $file, $namaBaru);
            $nama[] = $namaBaru;
        }

        return $nama;
    }

    /** @param string[] $nama */
    public function hapus(string $folder, array $nama): void
    {
        foreach ($nama as $berkas) {
            Storage::disk($this->disk)->delete($folder.'/'.basename($berkas));
        }
    }
}
