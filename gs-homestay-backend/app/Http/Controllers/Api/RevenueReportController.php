<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LaporanPendapatanRequest;
use App\Services\LaporanPendapatanService;
use Illuminate\Http\JsonResponse;

/** UC-13 Laporan Pendapatan: Host (homestay miliknya) dan Pengawas Sistem (seluruh sistem, filter host_id opsional). */
class RevenueReportController extends Controller
{
    public function __construct(private LaporanPendapatanService $layanan)
    {
    }

    /** GET /api/host/reports/revenue */
    public function host(LaporanPendapatanRequest $request): JsonResponse
    {
        return $this->jawab($this->layanan->susun($request, (int) $request->user()->id_akun));
    }

    /** GET /api/admin/reports/revenue?host_id= */
    public function admin(LaporanPendapatanRequest $request): JsonResponse
    {
        $idHost = $request->filled('host_id') ? (int) $request->input('host_id') : null;

        return $this->jawab($this->layanan->susun($request, $idHost));
    }

    private function jawab(array $data): JsonResponse
    {
        return response()->json([
            'message' => $data['total_bookings'] === 0 ? 'Tidak ada data pada periode ini' : 'OK',
            'data' => $data,
        ]);
    }
}
