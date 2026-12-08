<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\StatusPemesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\AlasanPenolakanRequest;
use App\Http\Resources\BookingResource;
use App\Models\Pemesanan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * UC-15 Verifikasi Pembayaran (khusus Pengawas Sistem / role admin).
 * Terima/tolak hanya sah saat status menunggu_verifikasi (selain itu 409, mis. sudah diproses Pengawas lain).
 */
class PaymentVerificationController extends Controller
{
    /**
     * GET /api/admin/payment-verifications?per_page=&page= : antrean menunggu_verifikasi,
     * yang paling lama menunggu di urutan teratas (kode_booking naik). per_page=1 untuk badge sidebar.
     */
    public function index(Request $request): JsonResponse
    {
        $halaman = Pemesanan::query()
            ->statusApi(StatusPemesanan::MenungguVerifikasi)
            ->with(BookingResource::RELASI)
            ->orderBy('pemesanan.kode_booking')
            ->paginate(ApiResponse::perPage($request))
            ->withQueryString();

        return ApiResponse::paginated($halaman, BookingResource::class);
    }

    /** GET /api/admin/payment-verifications/{id} : tetap dapat dibuka walau status sudah berubah (untuk menyegarkan tampilan saat 409) */
    public function show(string $id): JsonResponse
    {
        $pemesanan = Pemesanan::query()->with(BookingResource::RELASI)->findOrFail($id);

        return ApiResponse::ok(new BookingResource($pemesanan), 'OK');
    }

    /** POST /api/admin/payment-verifications/{id}/approve */
    public function approve(Request $request, string $id): JsonResponse
    {
        $pemesanan = DB::transaction(function () use ($request, $id) {
            $pemesanan = Pemesanan::query()->lockForUpdate()->findOrFail($id);
            $this->pastikanMenungguVerifikasi($pemesanan);

            if (! $pemesanan->buktiPembayaran()->exists()) {
                abort(409, 'Pemesanan ini belum memiliki bukti pembayaran.');
            }

            $pemesanan->setTerverifikasi($request->user())->save();

            return $pemesanan;
        });

        return ApiResponse::ok(
            new BookingResource($pemesanan->load(BookingResource::RELASI)),
            'Pembayaran berhasil diverifikasi.'
        );
    }

    /** POST /api/admin/payment-verifications/{id}/reject  body: { "reason": "..." } */
    public function reject(AlasanPenolakanRequest $request, string $id): JsonResponse
    {
        $pemesanan = DB::transaction(function () use ($request, $id) {
            $pemesanan = Pemesanan::query()->lockForUpdate()->findOrFail($id);
            $this->pastikanMenungguVerifikasi($pemesanan);

            $pemesanan->setPembayaranDitolak($request->user(), $request->alasan())->save();

            return $pemesanan;
        });

        return ApiResponse::ok(
            new BookingResource($pemesanan->load(BookingResource::RELASI)),
            'Pembayaran ditolak. Tamu dapat mengunggah ulang bukti pembayaran.'
        );
    }

    private function pastikanMenungguVerifikasi(Pemesanan $pemesanan): void
    {
        $status = $pemesanan->status_enum;

        if ($status === StatusPemesanan::MenungguVerifikasi) {
            return;
        }

        abort(409, match ($status) {
            StatusPemesanan::MenungguPembayaran => 'Tamu belum mengunggah bukti pembayaran.',
            default => 'Status pemesanan sudah berubah menjadi "'.($status?->label() ?? 'tidak dikenal').'".',
        });
    }
}
