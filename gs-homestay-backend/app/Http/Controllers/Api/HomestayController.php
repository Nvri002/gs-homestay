<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchHomestayRequest;
use App\Http\Requests\ShowHomestayRequest;
use App\Http\Resources\HomestayResource;
use App\Models\Homestay;
use App\Services\AvailabilityService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/** UC-03 Cari Homestay & Kamar Tersedia, UC-04 Lihat Detail Homestay (publik, tanpa login). */
class HomestayController extends Controller
{
    public function __construct(private AvailabilityService $ketersediaan)
    {
    }

    /**
     * GET /api/homestays
     * - Tanpa tanggal : homestay Aktif + min_price (dari kamar aktif yang lolos filter) + rooms[].
     * - Bertanggal    : hanya homestay yang punya >= 1 kamar aktif TERSEDIA; rooms[] hanya kamar
     *                   tersedia, dengan nights, total_price, is_available = true.
     * Filter kamar (guests, min_price, max_price, room_type, facilities[]) berlaku bila dikirim.
     */
    public function index(SearchHomestayRequest $request): JsonResponse
    {
        $filter = $request->filterKamar();
        $rentang = $request->rentang();

        $adaFilterKamar = $rentang !== null
            || $filter['guests'] !== null
            || $filter['min_price'] !== null
            || $filter['max_price'] !== null
            || $filter['room_type'] !== null
            || $filter['facilities'] !== [];

        $saringKamar = function ($kamar) use ($filter, $rentang) {
            $kamar->aktif()->harga($filter['min_price'], $filter['max_price']);

            if ($filter['guests'] !== null) {
                $kamar->kapasitasMin($filter['guests']);
            }
            if ($filter['room_type'] !== null) {
                $kamar->tipe($filter['room_type']);
            }
            if ($filter['facilities'] !== []) {
                $kamar->fasilitas($filter['facilities']);
            }
            if ($rentang !== null) {
                $kamar->tersedia($rentang[0], $rentang[1]);
            }

            return $kamar;
        };

        $query = Homestay::query()
            ->aktif()
            ->with(['kamar' => fn ($k) => $saringKamar($k)->orderBy('kamar.harga_per_malam')->orderBy('kamar.nama_kamar')]);

        if ($adaFilterKamar) {
            $query->whereHas('kamar', $saringKamar);
        }

        $halaman = $query->orderBy('homestay.nama')->orderBy('homestay.id_homestay')
            ->paginate($request->perPage())
            ->withQueryString();

        $malam = $rentang[2] ?? null;

        return response()->json([
            'data' => $halaman->getCollection()
                ->map(fn (Homestay $h) => (new HomestayResource($h, $malam, null, $rentang !== null))->resolve($request))
                ->values()
                ->all(),
            'meta' => ApiResponse::meta($halaman),
        ]);
    }

    /**
     * GET /api/homestays/{id}
     * Homestay Aktif (404 bila nonaktif/tidak ada) + semua kamar aktif. Bila check_in & check_out
     * dikirim: nights, total_price, is_available per kamar (guests ikut menentukan kapasitas).
     */
    public function show(ShowHomestayRequest $request, int $id): JsonResponse
    {
        $homestay = Homestay::query()
            ->aktif()
            ->with(['kamar' => fn ($k) => $k->aktif()->orderBy('kamar.harga_per_malam')->orderBy('kamar.nama_kamar')])
            ->findOrFail($id);

        $rentang = $request->rentang();
        $tersedia = null;

        if ($rentang !== null) {
            $bentrok = $this->ketersediaan->idKamarBentrok(
                $homestay->kamar->pluck('id_kamar')->map(fn ($v) => (int) $v)->all(),
                $rentang[0],
                $rentang[1]
            );

            $tersedia = [];
            foreach ($homestay->kamar as $kamar) {
                $kamar->setRelation('homestay', $homestay);
                $hasil = $this->ketersediaan->nilai(
                    $kamar,
                    $request->jumlahTamu(),
                    in_array((int) $kamar->id_kamar, $bentrok, true)
                );
                $tersedia[(int) $kamar->id_kamar] = $hasil['is_available'];
            }
        }

        return ApiResponse::ok(
            new HomestayResource($homestay, $rentang[2] ?? null, $tersedia),
            'OK'
        );
    }
}
