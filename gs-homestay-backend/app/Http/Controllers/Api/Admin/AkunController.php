<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\Peran;
use App\Enums\StatusAktif;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexAkunRequest;
use App\Http\Requests\StoreAkunHostRequest;
use App\Http\Requests\UpdateAkunRequest;
use App\Http\Requests\UpdateStatusAkunRequest;
use App\Http\Resources\AkunResource;
use App\Models\Akun;
use App\Support\ApiResponse;
use App\Support\KataSandiSementara;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/** UC-14 Kelola Akun Pengguna (khusus Pengawas Sistem / role admin). */
class AkunController extends Controller
{
    /** GET /api/admin/users?search=&role=&status=&per_page=&page= */
    public function index(IndexAkunRequest $request): JsonResponse
    {
        $query = Akun::query();

        if (($kata = trim((string) $request->validated('search', ''))) !== '') {
            $like = '%'.addcslashes($kata, '\\%_').'%';
            $query->where(function (Builder $w) use ($like) {
                $w->where('nama_lengkap', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('nomor_telepon', 'like', $like);
            });
        }

        if ($role = $request->validated('role')) {
            $query->where('peran', Peran::fromApi($role)->value);
        }

        if ($status = $request->validated('status')) {
            $query->where('status', StatusAktif::fromApi($status)->value);
        }

        $halaman = $query->orderBy('nama_lengkap')->orderBy('id_akun')
            ->paginate($request->perPage())
            ->withQueryString();

        return ApiResponse::paginated($halaman, AkunResource::class);
    }

    /** POST /api/admin/users : akun baru otomatis berperan Host dan berstatus Aktif. */
    public function store(StoreAkunHostRequest $request): JsonResponse
    {
        $akun = Akun::create([
            'nama_lengkap' => $request->validated('name'),
            'email' => $request->validated('email'),
            'nomor_telepon' => $request->validated('phone'),
            'kata_sandi' => $request->validated('password'),
            'peran' => Peran::Host,
            'status' => StatusAktif::Aktif,
        ]);

        return ApiResponse::ok(new AkunResource($akun), 'Akun Host berhasil ditambahkan.', 201);
    }

    /** PUT /api/admin/users/{akun} : ubah nama, email, telepon. */
    public function update(UpdateAkunRequest $request, Akun $akun): JsonResponse
    {
        $akun->update([
            'nama_lengkap' => $request->validated('name'),
            'email' => $request->validated('email'),
            'nomor_telepon' => $request->validated('phone'),
        ]);

        return ApiResponse::ok(new AkunResource($akun), 'Data akun berhasil diperbarui.');
    }

    /**
     * PATCH /api/admin/users/{akun}/status
     * Menonaktifkan akun mencabut seluruh tokennya; menonaktifkan akun sendiri => 409.
     */
    public function updateStatus(UpdateStatusAkunRequest $request, Akun $akun): JsonResponse
    {
        $target = StatusAktif::fromApi($request->validated('status'));

        if ($target === StatusAktif::Nonaktif && $request->user()->is($akun)) {
            return ApiResponse::error('Anda tidak dapat menonaktifkan akun Anda sendiri.', 409);
        }

        DB::transaction(function () use ($akun, $target) {
            $akun->status = $target;
            $akun->save();

            if ($target === StatusAktif::Nonaktif) {
                $akun->tokens()->delete();
            }
        });

        return ApiResponse::ok(
            new AkunResource($akun),
            $target === StatusAktif::Aktif ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.'
        );
    }

    /**
     * POST /api/admin/users/{akun}/reset-password
     * Membuat kata sandi sementara (ditampilkan SEKALI di respons) dan mencabut token lama akun tersebut.
     * Bila yang direset adalah akun admin yang sedang login, token yang sedang dipakai dipertahankan.
     */
    public function resetPassword(Request $request, Akun $akun): JsonResponse
    {
        $sementara = KataSandiSementara::buat();

        DB::transaction(function () use ($request, $akun, $sementara) {
            $akun->kata_sandi = $sementara; // di-hash oleh cast 'hashed'
            $akun->save();

            $tokens = $akun->tokens();
            $sedangDipakai = $request->user()->is($akun) ? $request->user()->currentAccessToken() : null;
            if ($sedangDipakai instanceof PersonalAccessToken) {
                $tokens->where('id', '!=', $sedangDipakai->getKey());
            }
            $tokens->delete();
        });

        return ApiResponse::ok([
            'user_id' => (int) $akun->id_akun,
            'name' => $akun->nama_lengkap,
            'email' => $akun->email,
            'temporary_password' => $sementara,
        ], 'Kata sandi berhasil direset.');
    }
}
