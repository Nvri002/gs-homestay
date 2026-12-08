<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Homestay pada respons publik. Relasi `kamar` harus sudah dimuat (eager load) sesuai kebutuhan:
 *  - daftar bertanggal   : hanya kamar tersedia      -> $semuaTersedia = true
 *  - detail bertanggal   : semua kamar aktif         -> $tersedia = [id_kamar => bool]
 *  - tanpa tanggal       : nights/total_price/is_available = null
 * min_price = harga per malam terendah dari kamar yang ikut ditampilkan (null bila tidak ada).
 *
 * @mixin \App\Models\Homestay
 */
class HomestayResource extends JsonResource
{
    /**
     * @param  array<int,bool>|null  $tersedia
     */
    public function __construct(
        $resource,
        protected ?int $malam = null,
        protected ?array $tersedia = null,
        protected bool $semuaTersedia = false,
    ) {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $kamar = $this->kamar;
        $terendah = $kamar->min('harga_per_malam');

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
            'min_price' => $terendah !== null ? (int) $terendah : null,
            'rooms' => $kamar->map(function ($k) use ($request) {
                $tersedia = $this->semuaTersedia ? true : ($this->tersedia[$k->id_kamar] ?? null);

                return (new RoomResource($k, $this->malam, $tersedia))->resolve($request);
            })->values()->all(),
        ];
    }
}
