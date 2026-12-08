<?php

namespace App\Http\Requests;

use App\Models\Homestay;
use App\Support\Katalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * UC-09: POST /api/host/homestays (tambah) dan PUT /api/host/homestays/{id} (ubah; boleh POST + _method=PUT).
 * Tambah : photos[] wajib minimal 1.
 * Ubah   : penggantian penuh data teks (facilities kosong/tidak dikirim = daftar kosong);
 *          photos[] dikirim = MENGGANTIKAN foto lama, tidak dikirim = foto lama dipertahankan.
 */
class SimpanHomestayRequest extends FormRequest
{
    use PesanValidasi;

    private function membuat(): bool
    {
        return $this->route('id') === null;
    }

    public function authorize(): bool
    {
        // Milik Host lain / tidak ada => 404 (tanpa membocorkan keberadaan data)
        if (! $this->membuat()) {
            $ada = Homestay::query()->milikHost((int) $this->user()->id_akun)->whereKey($this->route('id'))->exists();
            abort_unless($ada, 404, 'Data tidak ditemukan.');
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'contact_phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:20'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'distinct', Rule::in(Katalog::FACILITIES)],
            'photos' => $this->membuat()
                ? ['required', 'array', 'min:1', 'max:'.Katalog::FOTO_MAKS_BERKAS]
                : ['nullable', 'array', 'max:'.Katalog::FOTO_MAKS_BERKAS],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png', 'max:'.Katalog::FOTO_MAX_KB],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'contact_phone.regex' => 'Nomor kontak hanya boleh berisi angka.',
            'photos.required' => 'Unggah minimal 1 foto.',
            'photos.min' => 'Unggah minimal 1 foto.',
            'photos.max' => 'Maksimal '.Katalog::FOTO_MAKS_BERKAS.' foto.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
            'photos.*.mimes' => 'Foto harus berformat JPG atau PNG.',
            'photos.*.image' => 'Berkas harus berupa gambar JPG atau PNG.',
        ]);
    }

    public function attributes(): array
    {
        return array_merge($this->namaAtribut(), ['name' => 'Nama homestay']);
    }
}
