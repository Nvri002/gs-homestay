<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoomAvailabilityRequest;
use App\Models\Kamar;
use App\Services\AvailabilityService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/** UC-05 Cek Ketersediaan Kamar: GET /api/rooms/{kamar}/availability?check_in&check_out&guests */
class RoomAvailabilityController extends Controller
{
    public function __invoke(RoomAvailabilityRequest $request, Kamar $kamar, AvailabilityService $layanan): JsonResponse
    {
        [$masuk, $keluar, $malam] = $request->rentang();

        $kamar->loadMissing('homestay');

        $bentrok = in_array(
            (int) $kamar->id_kamar,
            $layanan->idKamarBentrok([(int) $kamar->id_kamar], $masuk, $keluar),
            true
        );
        $hasil = $layanan->nilai($kamar, $request->jumlahTamu(), $bentrok);
        $harga = (int) $kamar->harga_per_malam;

        return ApiResponse::ok([
            'room_id' => (int) $kamar->id_kamar,
            'room_name' => $kamar->nama_kamar,
            'homestay_id' => (int) $kamar->id_homestay,
            'homestay_name' => $kamar->homestay?->nama,
            'room_type' => $kamar->tipe_kamar,
            'capacity' => (int) $kamar->kapasitas,
            'price_per_night' => $harga,
            'check_in' => $masuk->toDateString(),
            'check_out' => $keluar->toDateString(),
            'nights' => $malam,
            'total_price' => $harga * $malam,
            'is_available' => $hasil['is_available'],
            'reason' => $hasil['reason'],
        ], 'OK');
    }
}
