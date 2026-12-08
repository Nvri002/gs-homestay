<?php

namespace App\Http\Controllers\Api;

use App\Enums\Peran;
use App\Enums\StatusAktif;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\AkunResource;
use App\Models\Akun;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /** Hash bcrypt tiruan agar waktu respons login tidak membocorkan apakah email terdaftar. */
    private const HASH_TIRUAN = '$2y$12$GmLJ1niM8wudQJ5SLbsQYO9Ja7.R6zmRVvc2bpMrhdYsbryr4rNWS';

    /** UC-01 Registrasi: akun baru selalu berperan Tamu dan berstatus Aktif. */
    public function register(RegisterRequest $request): JsonResponse
    {
        $akun = Akun::create([
            'nama_lengkap' => $request->validated('name'),
            'email' => $request->validated('email'),
            'nomor_telepon' => $request->validated('phone'),
            'kata_sandi' => $request->validated('password'), // di-hash oleh cast 'hashed'
            'peran' => Peran::Tamu,
            'status' => StatusAktif::Aktif,
        ]);

        return ApiResponse::ok(new AkunResource($akun), 'Registrasi berhasil', 201);
    }

    /** UC-02 Login (Tamu, Host, Pengawas Sistem): mengembalikan data.token dan data.user. */
    public function login(LoginRequest $request): JsonResponse
    {
        $akun = Akun::where('email', $request->validated('email'))->first();

        $hashCocok = Hash::check($request->validated('password'), $akun?->kata_sandi ?? self::HASH_TIRUAN);

        if ($akun === null || ! $hashCocok) {
            return ApiResponse::error('Email atau kata sandi salah.', 401);
        }

        if (! $akun->isAktif()) {
            return ApiResponse::error('Akun Anda tidak aktif. Silakan hubungi Pengawas Sistem.', 403);
        }

        $token = $akun->createToken('gsh-api')->plainTextToken;

        return ApiResponse::ok([
            'token' => $token,
            'user' => (new AkunResource($akun))->resolve($request),
        ], 'Login berhasil');
    }

    /** Data user yang sedang login (objek user langsung di data). */
    public function profile(Request $request): JsonResponse
    {
        return ApiResponse::ok(new AkunResource($request->user()), 'OK');
    }

    /** Mencabut token yang sedang dipakai. */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return ApiResponse::ok(null, 'Logout berhasil');
    }
}
