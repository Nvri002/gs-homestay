<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Kamar pada respons publik (GET /homestays, GET /homestays/{id}).
 * nights, total_price, is_available hanya terisi bila tanggal dikirim (selain itu null).
 *
 * @mixin \App\Models\Kamar
 */
class RoomResource extends JsonResource
{
    public function __construct($resource, protected ?int $malam = null, protected ?bool $tersedia = null)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $harga = (int) $this->harga_per_malam;

        return [
            'id' => (int) $this->id_kamar,
            'homestay_id' => (int) $this->id_homestay,
            'name' => $this->nama_kamar,
            'room_type' => $this->tipe_kamar,
            'capacity' => (int) $this->kapasitas,
            'description' => $this->description,
            'facilities' => $this->facilities,
            'photos' => $this->photos,
            'price_per_night' => $harga,
            'status' => $this->status?->api(),
            'nights' => $this->malam,
            'total_price' => $this->malam !== null ? $harga * $this->malam : null,
            'is_available' => $this->malam !== null ? $this->tersedia : null,
        ];
    }
}
