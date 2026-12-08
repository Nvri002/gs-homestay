<?php

namespace App\Http\Controllers\Api\Host;

use App\Enums\StatusAktif;
use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanHomestayRequest;
use App\Http\Resources\HostHomestayResource;
use App\Models\Homestay;
use App\Models\Kamar;
use App\Models\Pemesanan;
use App\Services\FotoService;
use App\Support\ApiResponse;
use App\Support\DaftarKoma;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/** UC-09 Kelola Data Homestay (khusus Host; hanya homestay milik sendiri, selain itu 404). */
class HomestayController extends Controller
{
    public function __construct(private FotoService $foto)
    {
    }

    private function milikSaya(Request $request)
    {
        return Homestay::query()->milikHost((int) $request->user()->id_akun);
    }

    /** GET /api/host/homestays?per_page=&page= (termasuk yang nonaktif) */
    public function index(Request $request): JsonResponse
    {
        $halaman = $this->milikSaya($request)
            ->withCount('kamar')
            ->orderBy('homestay.nama')->orderBy('homestay.id_homestay')
            ->paginate(ApiResponse::perPage($request))
            ->withQueryString();

        return ApiResponse::paginated($halaman, HostHomestayResource::class);
    }

    /** GET /api/host/homestays/{id} */
    public function show(Request $request, int $id): JsonResponse
    {
        $homestay = $this->milikSaya($request)->withCount('kamar')->findOrFail($id);

        return ApiResponse::ok(new HostHomestayResource($homestay), 'OK');
    }

    /** POST /api/host/homestays (multipart) */
    public function store(SimpanHomestayRequest $request): JsonResponse
    {
        $baru = [];

        try {
            $homestay = DB::transaction(function () use ($request, &$baru) {
                $homestay = Homestay::create([
                    'id_akun' => $request->user()->id_akun,
                    'nama' => $request->validated('name'),
                    'alamat' => $request->validated('address'),
                    'deskripsi' => $request->validated('description'),
                    'fasilitas' => DaftarKoma::keTeks($request->validated('facilities') ?? []),
                    'nomor_kontak' => $request->validated('contact_phone'),
                    'foto' => null,
                    'status' => StatusAktif::Aktif,
                ]);

                $baru = $this->foto->simpan($request->file('photos', []), Homestay::DIR_FOTO, 'h'.$homestay->id_homestay);
                $homestay->photo_files = $baru;
                $homestay->save();

                return $homestay;
            });
        } catch (Throwable $e) {
            $this->foto->hapus(Homestay::DIR_FOTO, $baru); // bersihkan berkas yatim
            throw $e;
        }

        return ApiResponse::ok(
            new HostHomestayResource($homestay->loadCount('kamar')),
            'Homestay berhasil ditambahkan.',
            201
        );
    }

    /** PUT /api/host/homestays/{id} (atau POST + _method=PUT, multipart) */
    public function update(SimpanHomestayRequest $request, int $id): JsonResponse
    {
        $homestay = $this->milikSaya($request)->findOrFail($id);
        $lama = $homestay->photo_files;
        $baru = [];

        try {
            DB::transaction(function () use ($request, $homestay, &$baru) {
                $homestay->fill([
                    'nama' => $request->validated('name'),
                    'alamat' => $request->validated('address'),
                    'deskripsi' => $request->validated('description'),
                    'fasilitas' => DaftarKoma::keTeks($request->validated('facilities') ?? []),
                    'nomor_kontak' => $request->validated('contact_phone'),
                ]);

                if ($request->hasFile('photos')) {
                    $baru = $this->foto->simpan($request->file('photos'), Homestay::DIR_FOTO, 'h'.$homestay->id_homestay);
                    $homestay->photo_files = $baru;
                }

                $homestay->save();
            });
        } catch (Throwable $e) {
            $this->foto->hapus(Homestay::DIR_FOTO, $baru);
            throw $e;
        }

        if ($baru !== []) {
            $this->foto->hapus(Homestay::DIR_FOTO, $lama); // foto baru MENGGANTIKAN foto lama
        }

        return ApiResponse::ok(
            new HostHomestayResource($homestay->loadCount('kamar')),
            'Homestay berhasil diperbarui.'
        );
    }

    /**
     * PATCH /api/host/homestays/{id}/deactivate
     * Ditolak (409) bila ada kamar di homestay ini yang masih memiliki reservasi aktif.
     */
    public function deactivate(Request $request, int $id): JsonResponse
    {
        $homestay = $this->milikSaya($request)->findOrFail($id);

        if ($homestay->status === StatusAktif::Nonaktif) {
            return ApiResponse::ok(new HostHomestayResource($homestay->loadCount('kamar')), 'Homestay sudah nonaktif.');
        }

        $kode = DB::transaction(function () use ($homestay) {
            // kunci baris homestay & kamarnya agar pemesanan baru (STEP 5) tidak menyelip saat pengecekan
            Homestay::query()->whereKey($homestay->getKey())->lockForUpdate()->first();
            $idKamar = Kamar::query()->where('kamar.id_homestay', $homestay->id_homestay)->lockForUpdate()->pluck('id_kamar');

            $aktif = Pemesanan::query()->reservasiAktif()->whereIn('id_kamar', $idKamar)->orderBy('kode_booking')->pluck('kode_booking');
            if ($aktif->isNotEmpty()) {
                return $aktif;
            }

            $homestay->status = StatusAktif::Nonaktif;
            $homestay->save();

            return null;
        });

        if ($kode !== null) {
            return ApiResponse::error(
                "Homestay tidak dapat dinonaktifkan karena masih memiliki {$kode->count()} reservasi aktif.",
                409,
                ['active_bookings' => $kode->take(10)->values()->all()]
            );
        }

        return ApiResponse::ok(new HostHomestayResource($homestay->loadCount('kamar')), 'Homestay berhasil dinonaktifkan.');
    }
}
