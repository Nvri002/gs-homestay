<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusPemesanan;
use App\Http\Controllers\Controller;
use App\Http\Requests\BuatPemesananRequest;
use App\Http\Requests\IndexPemesananRequest;
use App\Http\Requests\UnggahBuktiRequest;
use App\Http\Resources\BookingResource;
use App\Models\BuktiPembayaran;
use App\Models\Pemesanan;
use App\Services\BookingService;
use App\Support\ApiResponse;
use App\Support\Katalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** UC-06 Pesan Kamar, UC-07 Unggah Bukti Pembayaran, UC-08 Riwayat Pemesanan (khusus Tamu). */
class BookingController extends Controller
{
    public function __construct(private BookingService $layanan)
    {
    }

    /** Pemesanan milik Tamu yang sedang login (milik orang lain / tidak ada => 404). */
    private function milikSaya(Request $request)
    {
        return Pemesanan::query()->where('pemesanan.id_akun', $request->user()->id_akun);
    }

    /** POST /api/bookings/preview : ringkasan & total harga, tidak menulis ke database. */
    public function preview(BuatPemesananRequest $request): JsonResponse
    {
        return ApiResponse::ok($this->layanan->ringkasan($request->validated()), 'OK');
    }

    /** POST /api/bookings */
    public function store(BuatPemesananRequest $request): JsonResponse
    {
        $pemesanan = $this->layanan->buat($request->user(), $request->validated());

        return ApiResponse::ok(new BookingResource($pemesanan), 'Pemesanan berhasil dibuat.', 201);
    }

    /** GET /api/bookings?status=&per_page=&page= : terbaru dulu */
    public function index(IndexPemesananRequest $request): JsonResponse
    {
        $query = $this->milikSaya($request)->with(BookingResource::RELASI);

        if (($status = $request->statusDiminta()) !== []) {
            $query->statusApi($status);
        }

        $halaman = $query->terbaru()
            ->paginate(ApiResponse::perPage($request))
            ->withQueryString();

        return ApiResponse::paginated($halaman, BookingResource::class);
    }

    /** GET /api/bookings/{id} (id = kode_booking) */
    public function show(Request $request, string $id): JsonResponse
    {
        $pemesanan = $this->milikSaya($request)->with(BookingResource::RELASI)->findOrFail($id);

        return ApiResponse::ok(new BookingResource($pemesanan), 'OK');
    }

    /**
     * POST /api/bookings/{id}/payment-proof  (multipart: proof)
     * Hanya pada status menunggu_pembayaran (sebelum batas waktu) atau pembayaran_ditolak.
     * Berkas disimpan di disk privat: payment_proofs/{kode_booking}.{jpg|png|pdf}.
     */
    public function uploadProof(UnggahBuktiRequest $request, string $id): JsonResponse
    {
        /** @var UploadedFile $berkas */
        $berkas = $request->file('proof');

        $format = BuktiPembayaran::formatDariMime((string) $berkas->getMimeType());
        if ($format === null) {
            return ApiResponse::error(
                'Format berkas harus JPG, PNG, atau PDF.',
                422,
                ['errors' => ['proof' => ['Format berkas harus JPG, PNG, atau PDF.']]]
            );
        }

        $disk = Storage::disk(BuktiPembayaran::DISK);
        $pathBaru = BuktiPembayaran::pathUntuk($id, $format);
        $pathLama = null;
        $berkasTersimpan = false;

        try {
            $pemesanan = DB::transaction(function () use ($request, $id, $berkas, $format, $disk, $pathBaru, &$pathLama, &$berkasTersimpan) {
                // kunci baris agar tidak berbenturan dengan verifikasi Pengawas / unggahan ganda
                $pemesanan = $this->milikSaya($request)->lockForUpdate()->findOrFail($id);

                $this->pastikanBolehUnggah($pemesanan);

                $bukti = BuktiPembayaran::query()->where('kode_booking', $pemesanan->kode_booking)->first();
                $pathLama = $bukti?->path;

                $disk->putFileAs(BuktiPembayaran::DIR, $berkas, $id.'.'.$format);
                $berkasTersimpan = true;

                BuktiPembayaran::updateOrCreate(
                    ['kode_booking' => $pemesanan->kode_booking],
                    [
                        'nama_berkas' => self::namaAman($berkas, $format),
                        'format_berkas' => $format,
                        'ukuran_berkas' => max(1, (int) ceil($berkas->getSize() / 1024)), // dalam KB
                        'waktu_unggah' => now(),
                    ]
                );

                $pemesanan->setMenungguVerifikasi()->save();

                return $pemesanan;
            });
        } catch (Throwable $e) {
            // bersihkan berkas baru yang yatim (kecuali menimpa berkas lama yang sama)
            if ($berkasTersimpan && $pathLama !== $pathBaru) {
                $disk->delete($pathBaru);
            }
            throw $e;
        }

        // ekstensi berubah (mis. .jpg -> .pdf): hapus berkas lama agar tidak menyisakan file yatim
        if ($pathLama !== null && $pathLama !== $pathBaru) {
            $disk->delete($pathLama);
        }

        return ApiResponse::ok(
            new BookingResource($pemesanan->load(BookingResource::RELASI)),
            'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi.'
        );
    }

    private function pastikanBolehUnggah(Pemesanan $pemesanan): void
    {
        $status = $pemesanan->status_enum;

        if ($status === StatusPemesanan::MenungguPembayaran) {
            if ($pemesanan->batas_waktu_pembayaran !== null && now()->greaterThan($pemesanan->batas_waktu_pembayaran)) {
                abort(409, 'Batas waktu pembayaran telah berakhir. Silakan buat pemesanan baru.');
            }

            return;
        }

        if ($status === StatusPemesanan::PembayaranDitolak) {
            return; // unggah ulang diperbolehkan
        }

        abort(409, match ($status) {
            StatusPemesanan::MenungguVerifikasi => 'Bukti pembayaran sudah dikirim dan sedang menunggu verifikasi.',
            StatusPemesanan::PembayaranTerverifikasi, StatusPemesanan::Terkonfirmasi => 'Pembayaran sudah diverifikasi sehingga bukti tidak dapat diunggah ulang.',
            StatusPemesanan::Ditolak => 'Pemesanan ini sudah ditolak oleh Host.',
            default => 'Bukti pembayaran tidak dapat diunggah pada status pemesanan ini.',
        });
    }

    /** Nama berkas asli klien (tanpa path & karakter kontrol), maks 255 karakter. */
    private static function namaAman(UploadedFile $berkas, string $format): string
    {
        $nama = basename(str_replace('\\', '/', (string) $berkas->getClientOriginalName()));
        $nama = trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', '', $nama));

        return $nama === '' ? 'bukti.'.$format : Str::limit($nama, 255, '');
    }
}
