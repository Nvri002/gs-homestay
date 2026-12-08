<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Tabel akun -> JSON API.
 *   id_akun -> id, nama_lengkap -> name, nomor_telepon -> phone,
 *   peran -> role (tamu|host|admin), status -> status (aktif|nonaktif).
 * kata_sandi tidak pernah dikirim. Tabel akun tidak punya kolom waktu dibuat => created_at: null.
 *
 * @mixin \App\Models\Akun
 */
class AkunResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id_akun,
            'name' => $this->nama_lengkap,
            'email' => $this->email,
            'phone' => $this->nomor_telepon,
            'role' => $this->peran?->api(),
            'status' => $this->status?->api(),
            'created_at' => null,
        ];
    }
}
