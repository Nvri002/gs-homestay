<?php

namespace App\Http\Requests;

use App\Models\Pemesanan;
use App\Support\Katalog;
use Illuminate\Foundation\Http\FormRequest;

/**
 * UC-07: POST /api/bookings/{id}/payment-proof (multipart, field "proof").
 * Pemesanan milik Tamu lain / tidak ada => 404 (dicek sebelum validasi berkas).
 */
class UnggahBuktiRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        $milikSaya = Pemesanan::query()
            ->where('pemesanan.id_akun', $this->user()->id_akun)
            ->whereKey($this->route('id'))
            ->exists();

        abort_unless($milikSaya, 404, 'Data tidak ditemukan.');

        return true;
    }

    public function rules(): array
    {
        return [
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.Katalog::PROOF_MAX_KB],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'proof.required' => 'Berkas bukti pembayaran wajib dipilih.',
            'proof.mimes' => 'Format berkas harus JPG, PNG, atau PDF.',
            'proof.max' => 'Ukuran berkas maksimal 2 MB.',
            'proof.uploaded' => 'Berkas gagal diunggah (ukuran melebihi batas atau berkas rusak).',
        ]);
    }
}
