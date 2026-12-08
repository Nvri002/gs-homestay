<?php

namespace App\Http\Controllers\Api\Host;

use App\Enums\StatusAktif;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexHostKamarRequest;
use App\Http\Requests\SimpanKamarRequest;
use App\Http\Resources\HostRoomResource;
use App\Models\Kamar;
use App\Models\Pemesanan;
use App\Services\FotoService;
use App\Support\ApiResponse;
use App\Support\DaftarKoma;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/** UC-10 Kelola Data Kamar (khusus Host; hanya kamar pada homestay milik sendiri, selain itu 404). */
class RoomController extends Controller
{
    public function __construct(private FotoService $foto)
    {
    }

    private function milikSaya(Request $request)
    {
        return Kamar::query()->whereHas(
            'homestay',
            fn ($h) => $h->where('homestay.id_akun', $request->user()->id_akun)
        );
    }

    /** GET /api/host/rooms?homestay_id=&per_page=&page= */
    public function index(IndexHostKamarRequest $request): JsonResponse
    {
        $query = $this->milikSaya($request)->with('homestay');

        if ($request->filled('homestay_id')) {
            $query->where('kamar.id_homestay', (int) $request->input('homestay_id'));
        }

        $halaman = $query->orderBy('kamar.id_homestay')->orderBy('kamar.nama_kamar')
            ->paginate(ApiResponse::perPage($request))
            ->withQueryString();

        return ApiResponse::paginated($halaman, HostRoomResource::class);
    }

    /** POST /api/host/rooms (multipart) */
    public function store(SimpanKamarRequest $request): JsonResponse
    {
        $baru = [];

        try {
            $kamar = DB::transaction(function () use ($request, &$baru) {
                $kamar = Kamar::create([
                    'id_homestay' => (int) $request->validated('homestay_id'),
                    'nama_kamar' => $request->validated('name'),
                    'tipe_kamar' => $request->validated('room_type'),
                    'kapasitas' => (int) $request->validated('capacity'),
                    'harga_per_malam' => $request->harga(),
                    'fasilitas' => DaftarKoma::keTeks($request->validated('facilities') ?? []),
                    'foto' => null,
                    'status' => StatusAktif::Aktif,
                ]);

                if ($request->hasFile('photos')) {
                    $baru = $this->foto->simpan($request->file('photos'), Kamar::DIR_FOTO, 'k'.$kamar->id_kamar);
                    $kamar->photo_files = $baru;
                    $kamar->save();
                }

                return $kamar;
            });
        } catch (Throwable $e) {
            $this->foto->hapus(Kamar::DIR_FOTO, $baru);
            throw $e;
        }

        return ApiResponse::ok(new HostRoomResource($kamar->load('homestay')), 'Kamar berhasil ditambahkan.', 201);
    }

    /** PUT /api/host/rooms/{id} (atau POST + _method=PUT, multipart) */
    public function update(SimpanKamarRequest $request, int $id): JsonResponse
    {
        $kamar = $this->milikSaya($request)->findOrFail($id);
        $lama = $kamar->photo_files;
        $baru = [];

        try {
            DB::transaction(function () use ($request, $kamar, &$baru) {
                // Perubahan harga hanya berlaku untuk pemesanan baru (pemesanan lama menyimpan harga sendiri).
                $kamar->fill([
                    'nama_kamar' => $request->validated('name'),
                    'tipe_kamar' => $request->validated('room_type'),
                    'kapasitas' => (int) $request->validated('capacity'),
                    'harga_per_malam' => $request->harga(),
                    'fasilitas' => DaftarKoma::keTeks($request->validated('facilities') ?? []),
                ]);

                if ($request->hasFile('photos')) {
                    $baru = $this->foto->simpan($request->file('photos'), Kamar::DIR_FOTO, 'k'.$kamar->id_kamar);
                    $kamar->photo_files = $baru;
                }

                $kamar->save();
            });
        } catch (Throwable $e) {
            $this->foto->hapus(Kamar::DIR_FOTO, $baru);
            throw $e;
        }

        if ($baru !== []) {
            $this->foto->hapus(Kamar::DIR_FOTO, $lama);
        }

        return ApiResponse::ok(new HostRoomResource($kamar->load('homestay')), 'Kamar berhasil diperbarui.');
    }

    /** PATCH /api/host/rooms/{id}/deactivate : 409 bila kamar masih punya reservasi aktif */
    public function deactivate(Request $request, int $id): JsonResponse
    {
        $kamar = $this->milikSaya($request)->findOrFail($id);

        if ($kamar->status === StatusAktif::Nonaktif) {
            return ApiResponse::ok(new HostRoomResource($kamar->load('homestay')), 'Kamar sudah nonaktif.');
        }

        $kode = DB::transaction(function () use ($kamar) {
            Kamar::query()->whereKey($kamar->getKey())->lockForUpdate()->first(); // serialisasi dengan pemesanan baru

            $aktif = Pemesanan::query()->reservasiAktif()->where('id_kamar', $kamar->id_kamar)->orderBy('kode_booking')->pluck('kode_booking');
            if ($aktif->isNotEmpty()) {
                return $aktif;
            }

            $kamar->status = StatusAktif::Nonaktif;
            $kamar->save();

            return null;
        });

        if ($kode !== null) {
            return ApiResponse::error(
                "Kamar tidak dapat dinonaktifkan karena masih memiliki {$kode->count()} reservasi aktif.",
                409,
                ['active_bookings' => $kode->take(10)->values()->all()]
            );
        }

        return ApiResponse::ok(new HostRoomResource($kamar->load('homestay')), 'Kamar berhasil dinonaktifkan.');
    }
}
