<?php

namespace App\Http\Requests;

/**
 * Pesan validasi bahasa Indonesia yang dipakai bersama oleh semua FormRequest
 * (menggantikan versi STEP 3/4; himpunan pesan dan nama atribut diperluas, kompatibel ke belakang).
 */
trait PesanValidasi
{
    /** @return array<string,string> */
    protected function pesanBawaan(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'required_with' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'email' => 'Format :attribute tidak valid.',
            'unique' => ':attribute sudah terdaftar.',
            'confirmed' => 'Konfirmasi :attribute tidak sama.',
            'in' => ':attribute tidak valid.',
            'integer' => ':attribute harus berupa angka bulat.',
            'numeric' => ':attribute harus berupa angka.',
            'array' => ':attribute harus berupa daftar.',
            'distinct' => ':attribute tidak boleh duplikat.',
            'date_format' => 'Format :attribute harus YYYY-MM-DD.',
            'exists' => ':attribute tidak ditemukan.',
            'min.string' => ':attribute minimal :min karakter.',
            'max.string' => ':attribute maksimal :max karakter.',
            'min.numeric' => ':attribute minimal :min.',
            'max.numeric' => ':attribute maksimal :max.',
            'gt.numeric' => ':attribute harus lebih dari :value.',
            'min.array' => ':attribute minimal :min berkas.',
            'max.array' => ':attribute maksimal :max berkas.',
            'regex' => 'Format :attribute tidak valid.',
            'file' => ':attribute harus berupa berkas.',
            'image' => ':attribute harus berupa gambar.',
            'mimes' => ':attribute harus berformat JPG atau PNG.',
            'max.file' => 'Ukuran :attribute maksimal :max KB.',
            'required_if' => ':attribute wajib diisi.',
            'after_or_equal' => ':attribute tidak boleh sebelum :date.',
            'uploaded' => ':attribute gagal diunggah (berkas terlalu besar atau rusak).',
        ];
    }

    /** @return array<string,string> */
    protected function namaAtribut(): array
    {
        return [
            'name' => 'Nama lengkap',
            'email' => 'Email',
            'phone' => 'Nomor HP',
            'password' => 'Kata sandi',
            'status' => 'Status',
            'role' => 'Peran',
            'search' => 'Kata kunci',
            'per_page' => 'Jumlah per halaman',
            'page' => 'Halaman',
            'check_in' => 'Tanggal check-in',
            'check_out' => 'Tanggal check-out',
            'guests' => 'Jumlah tamu',
            'min_price' => 'Harga minimal',
            'max_price' => 'Harga maksimal',
            'room_type' => 'Tipe kamar',
            'facilities' => 'Fasilitas',
            'facilities.*' => 'Fasilitas',
            'address' => 'Alamat',
            'description' => 'Deskripsi',
            'contact_phone' => 'Nomor kontak',
            'photos' => 'Foto',
            'photos.*' => 'Foto',
            'homestay_id' => 'Homestay',
            'capacity' => 'Kapasitas',
            'price_per_night' => 'Harga per malam',
            'room_id' => 'Kamar',
            'guest_count' => 'Jumlah tamu',
            'notes' => 'Catatan khusus',
            'proof' => 'Bukti pembayaran',
            'reason' => 'Alasan penolakan',
            'month' => 'Bulan',
            'period' => 'Periode',
            'date' => 'Tanggal',
            'start_date' => 'Tanggal awal',
            'end_date' => 'Tanggal akhir',
            'host_id' => 'Host',
        ];
    }

    public function attributes(): array
    {
        return $this->namaAtribut();
    }
}
