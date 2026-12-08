<?php

namespace App\Http\Controllers\Api\Host;

use App\Enums\StatusPemesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\AlasanPenolakanRequest;
use App\Http\Requests\IndexHostBookingRequest;
use App\Http\Resources\BookingResource;
use App\Models\Pemesanan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * UC-11 Konfirmasi Reservasi (khusus Host; hanya pemesanan pada homestay milik sendiri, selain itu 404).
 * Konfirmasi/tolak hanya sah saat status pembayaran_terverifikasi, selain itu 409.
 */
class BookingController extends Controller
{
    private function milikSaya(Request $request)
    {
        return Pemesanan::query()->milikHost((int) $request->user()->id_akun);
    }

    /** GET /api/host/bookings?status=&homestay_id=&per_page=&page= (per_page=1 untuk badge antrean sidebar) */
    public function index(IndexHostBookingRequest $request): JsonResponse
    {
        $query = $this->milikSaya($request)->with(BookingResource::RELASI);

        if (($status = $request->statusDiminta()) !== []) {
            $query->statusApi($status);
        }

        if ($request->filled('homestay_id')) {
            $idHomestay = (int) $request->input('homestay_id');
            $query->whereHas('kamar', fn ($k) => $k->where('kamar.id_homestay', $idHomestay));
        }

        $halaman = $query->terbaru()
            ->paginate(ApiResponse::perPage($request))
            ->withQueryString();

        return ApiResponse::paginated($halaman, BookingResource::class);
    }

    /** GET /api/host/bookings/{id} (id = kode_booking) */
    public function show(Request $request, string $id): JsonResponse
    {
        $pemesanan = $this->milikSaya($request)->with(BookingResource::RELASI)->findOrFail($id);

        return ApiResponse::ok(new BookingResource($pemesanan), 'OK');
    }

    /** POST /api/host/bookings/{id}/confirm */
    public function confirm(Request $request, string $id): JsonResponse
    {
        $pemesanan = DB::transaction(function () use ($request, $id) {
            $pemesanan = $this->milikSaya($request)->lockForUpdate()->findOrFail($id);
            $this->pastikanMenungguKonfirmasi($pemesanan);

            $pemesanan->setTerkonfirmasi()->save();

            return $pemesanan;
        });

        return ApiResponse::ok(
            new BookingResource($pemesanan->load(BookingResource::RELASI)),
            'Reservasi berhasil dikonfirmasi.'
        );
    }

    /** POST /api/host/bookings/{id}/reject  body: { "reason": "..." } */
    public function reject(AlasanPenolakanRequest $request, string $id): JsonResponse
    {
        $pemesanan = DB::transaction(function () use ($request, $id) {
            $pemesanan = $this->milikSaya($request)->lockForUpdate()->findOrFail($id);
            $this->pastikanMenungguKonfirmasi($pemesanan);

            $pemesanan->setDitolakHost($request->alasan())->save(); // kamar langsung dilepas (status Ditolak tidak menahan)

            return $pemesanan;
        });

        return ApiResponse::ok(
            new BookingResource($pemesanan->load(BookingResource::RELASI)),
            'Reservasi berhasil ditolak.'
        );
    }

    private function pastikanMenungguKonfirmasi(Pemesanan $pemesanan): void
    {
        $status = $pemesanan->status_enum;

        if ($status === StatusPemesanan::PembayaranTerverifikasi) {
            return;
        }

        abort(409, match ($status) {
            StatusPemesanan::MenungguPembayaran,
            StatusPemesanan::MenungguVerifikasi,
            StatusPemesanan::PembayaranDitolak => 'Pembayaran belum diverifikasi oleh Pengawas Sistem (status saat ini: '.$status->label().').',
            default => 'Status reservasi sudah berubah menjadi "'.($status?->label() ?? 'tidak dikenal').'".',
        });
    }
}
