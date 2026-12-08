<?php

namespace App\Http\Requests;

use App\Models\Kamar;
use App\Support\Katalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * UC-10: POST /api/host/rooms (tambah) dan PUT /api/host/rooms/{id} (ubah; boleh POST + _method=PUT).
 * Tambah : homestay_id wajib milik Host ini. Ubah: homestay_id diabaikan (kamar tidak berpindah homestay).
 * Nama kamar unik per homestay (divalidasi di sini dan dijaga UNIQUE KEY uq_kamar_nama di database).
 * photos[] dikirim = MENGGANTIKAN foto lama. Tabel kamar tidak punya deskripsi: field description diabaikan.
 */
class SimpanKamarRequest extends FormRequest
{
    use PesanValidasi;

    private ?Kamar $kamarTarget = null;

    private function membuat(): bool
    {
        return $this->route('id') === null;
    }

    public function authorize(): bool
    {
        if (! $this->membuat()) {
            $this->kamarTarget = Kamar::query()
                ->whereHas('homestay', fn ($h) => $h->where('homestay.id_akun', $this->user()->id_akun))
                ->find($this->route('id'));
            abort_if($this->kamarTarget === null, 404, 'Data tidak ditemukan.');
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('room_type'))) {
            $this->merge(['room_type' => strtolower(trim($this->input('room_type')))]);
        }
    }

    public function rules(): array
    {
        $idHomestay = $this->kamarTarget?->id_homestay ?? $this->input('homestay_id');

        $unikNama = Rule::unique('kamar', 'nama_kamar')->where('id_homestay', $idHomestay);
        if ($this->kamarTarget !== null) {
            $unikNama = $unikNama->ignore($this->kamarTarget->id_kamar, 'id_kamar');
        }

        $aturan = [
            'name' => ['required', 'string', 'max:100', $unikNama],
            'room_type' => ['required', 'string', Rule::in(Katalog::ROOM_TYPES)],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
            'price_per_night' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', 'distinct', Rule::in(Katalog::FACILITIES)],
            'photos' => ['nullable', 'array', 'max:'.Katalog::FOTO_MAKS_BERKAS],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png', 'max:'.Katalog::FOTO_MAX_KB],
        ];

        if ($this->membuat()) {
            $aturan['homestay_id'] = [
                'required', 'integer',
                Rule::exists('homestay', 'id_homestay')->where('id_akun', $this->user()->id_akun),
            ];
        }

        return $aturan;
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'name.unique' => 'Nama kamar sudah dipakai di homestay ini.',
            'homestay_id.exists' => 'Homestay tidak ditemukan.',
            'photos.max' => 'Maksimal '.Katalog::FOTO_MAKS_BERKAS.' foto.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 2 MB.',
            'photos.*.mimes' => 'Foto harus berformat JPG atau PNG.',
            'photos.*.image' => 'Berkas harus berupa gambar JPG atau PNG.',
        ]);
    }

    public function attributes(): array
    {
        return array_merge($this->namaAtribut(), ['name' => 'Nama kamar']);
    }

    /** Harga dibulatkan ke rupiah bulat (kolom DECIMAL(12,2), API memakai bilangan bulat). */
    public function harga(): int
    {
        return (int) round((float) $this->validated('price_per_night'));
    }
}
