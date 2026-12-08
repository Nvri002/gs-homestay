<?php

namespace App\Http\Controllers\Api\Host;

use App\Http\Controllers\Controller;
use App\Http\Requests\KalenderRequest;
use App\Services\KalenderService;
use Illuminate\Http\JsonResponse;

/** UC-12 Pantau Ketersediaan Kamar: GET /api/host/availability?month=YYYY-MM&homestay_id=&room_type= */
class AvailabilityController extends Controller
{
    public function __invoke(KalenderRequest $request, KalenderService $layanan): JsonResponse
    {
        $hasil = $layanan->susun(
            (int) $request->user()->id_akun,
            $request->bulan(),
            $request->filled('homestay_id') ? (int) $request->input('homestay_id') : null,
            $request->filled('room_type') ? (string) $request->input('room_type') : null
        );

        return response()->json($hasil);
    }
}
