<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Kamar milik Host. Relasi `homestay` harus sudah dimuat (untuk homestay_name).
 *
 * @mixin \App\Models\Kamar
 */
class HostRoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id_kamar,
            'homestay_id' => (int) $this->id_homestay,
            'homestay_name' => $this->homestay?->nama,
            'name' => $this->nama_kamar,
            'room_type' => $this->tipe_kamar,
            'capacity' => (int) $this->kapasitas,
            'price_per_night' => (int) $this->harga_per_malam,
            'description' => $this->description,
            'facilities' => $this->facilities,
            'photos' => $this->photos,
            'status' => $this->status?->api(),
            'created_at' => null,
        ];
    }
}
