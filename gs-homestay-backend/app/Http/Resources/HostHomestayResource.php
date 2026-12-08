<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Homestay milik Host (termasuk yang nonaktif). Memerlukan withCount('kamar') / loadCount('kamar').
 *
 * @mixin \App\Models\Homestay
 */
class HostHomestayResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id_homestay,
            'name' => $this->nama,
            'address' => $this->alamat,
            'description' => $this->deskripsi,
            'contact_phone' => $this->nomor_kontak,
            'status' => $this->status?->api(),
            'facilities' => $this->facilities,
            'cover_photo' => $this->cover_photo,
            'photos' => $this->photos,
            'rooms_count' => (int) ($this->kamar_count ?? 0),
            'created_at' => null,
        ];
    }
}
