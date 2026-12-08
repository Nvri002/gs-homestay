<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BuktiPembayaran;
use App\Models\Pemesanan;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * GET /api/bookings/{id}/payment-proof : stream berkas bukti dari disk privat.
 * Boleh diakses: Tamu pemilik pemesanan, Host pemilik homestay dari kamar yang dipesan, dan Admin.
 */
class PaymentProofController extends Controller
{
    public function show(Request $request, string $id): JsonResponse|StreamedResponse
    {
        $pemesanan = Pemesanan::query()->with(['kamar.homestay', 'buktiPembayaran'])->findOrFail($id);
        $akun = $request->user();

        $diizinkan = $akun->isAdmin()
            || ($akun->isTamu() && (int) $pemesanan->id_akun === (int) $akun->id_akun)
            || ($akun->isHost() && (int) $pemesanan->kamar?->homestay?->id_akun === (int) $akun->id_akun);

        if (! $diizinkan) {
            return ApiResponse::error('Anda tidak memiliki akses ke bukti pembayaran ini.', 403);
        }

        $bukti = $pemesanan->buktiPembayaran;
        if ($bukti === null) {
            return ApiResponse::error('Bukti pembayaran belum tersedia.', 404);
        }

        $disk = Storage::disk(BuktiPembayaran::DISK);
        if (! $disk->exists($bukti->path)) {
            return ApiResponse::error('Berkas bukti pembayaran tidak ditemukan.', 404);
        }

        return $disk->response($bukti->path, $bukti->nama_berkas, [
            'Content-Type' => $bukti->mime_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
