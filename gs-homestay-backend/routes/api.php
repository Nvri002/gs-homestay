<?php

use App\Http\Controllers\Api\Admin\AkunController;
use App\Http\Controllers\Api\Admin\PaymentVerificationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\HomestayController;
use App\Http\Controllers\Api\Host\AvailabilityController as HostAvailabilityController;
use App\Http\Controllers\Api\Host\BookingController as HostBookingController;
use App\Http\Controllers\Api\Host\HomestayController as HostHomestayController;
use App\Http\Controllers\Api\Host\RoomController as HostRoomController;
use App\Http\Controllers\Api\PaymentProofController;
use App\Http\Controllers\Api\RevenueReportController;
use App\Http\Controllers\Api\RoomAvailabilityController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API GS Homestay Pekanbaru  (awalan /api otomatis)
|--------------------------------------------------------------------------
| STEP 3: autentikasi (UC-01, UC-02) dan kelola akun Pengawas Sistem (UC-14).
| STEP 4: pencarian publik (UC-03, UC-04, UC-05) dan kelola homestay/kamar Host (UC-09, UC-10).
| STEP 5: pemesanan, unggah bukti, riwayat Tamu (UC-06, UC-07, UC-08) dan stream bukti pembayaran.
| STEP 6: reservasi Host (UC-11), kalender (UC-12), laporan pendapatan (UC-13), verifikasi pembayaran (UC-15).
*/

// Format kode booking GSH-YYYYMMDD-XXXX (rute lain tidak cocok => 404 JSON)
$kodeBooking = 'GSH-[0-9]{8}-[0-9]{4,}';

// ---- Publik (tanpa login) ----
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::get('/homestays', [HomestayController::class, 'index']);
Route::get('/homestays/{id}', [HomestayController::class, 'show'])->whereNumber('id');
Route::get('/rooms/{kamar}/availability', RoomAvailabilityController::class)->whereNumber('kamar');

// ---- Wajib login (Bearer Token Sanctum) dan akun masih Aktif ----
Route::middleware(['auth:sanctum', 'akun.aktif'])->group(function () use ($kodeBooking) {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // ---- Tamu ----
    Route::middleware('role:tamu')->group(function () use ($kodeBooking) {
        Route::post('/bookings/preview', [BookingController::class, 'preview']);
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/bookings/{id}', [BookingController::class, 'show'])->where('id', $kodeBooking);
        Route::post('/bookings/{id}/payment-proof', [BookingController::class, 'uploadProof'])->where('id', $kodeBooking);
    });

    // Stream bukti pembayaran: Tamu pemilik, Host pemilik homestay, atau Admin (dicek di controller)
    Route::get('/bookings/{id}/payment-proof', [PaymentProofController::class, 'show'])->where('id', $kodeBooking);

    // ---- Host ----
    // Ubah data dengan multipart: kirim POST + field _method=PUT (Laravel tidak membaca multipart pada PUT asli).
    Route::prefix('host')->middleware('role:host')->group(function () use ($kodeBooking) {
        Route::get('/homestays', [HostHomestayController::class, 'index']);
        Route::post('/homestays', [HostHomestayController::class, 'store']);
        Route::get('/homestays/{id}', [HostHomestayController::class, 'show'])->whereNumber('id');
        Route::put('/homestays/{id}', [HostHomestayController::class, 'update'])->whereNumber('id');
        Route::patch('/homestays/{id}/deactivate', [HostHomestayController::class, 'deactivate'])->whereNumber('id');

        Route::get('/rooms', [HostRoomController::class, 'index']);
        Route::post('/rooms', [HostRoomController::class, 'store']);
        Route::put('/rooms/{id}', [HostRoomController::class, 'update'])->whereNumber('id');
        Route::patch('/rooms/{id}/deactivate', [HostRoomController::class, 'deactivate'])->whereNumber('id');

        // UC-11 Konfirmasi Reservasi
        Route::get('/bookings', [HostBookingController::class, 'index']);
        Route::get('/bookings/{id}', [HostBookingController::class, 'show'])->where('id', $kodeBooking);
        Route::post('/bookings/{id}/confirm', [HostBookingController::class, 'confirm'])->where('id', $kodeBooking);
        Route::post('/bookings/{id}/reject', [HostBookingController::class, 'reject'])->where('id', $kodeBooking);

        // UC-12 Kalender ketersediaan, UC-13 Laporan pendapatan
        Route::get('/availability', HostAvailabilityController::class);
        Route::get('/reports/revenue', [RevenueReportController::class, 'host']);
    });

    // ---- Pengawas Sistem (role: admin) ----
    Route::prefix('admin')->middleware('role:admin')->group(function () use ($kodeBooking) {
        Route::get('/users', [AkunController::class, 'index']);
        Route::post('/users', [AkunController::class, 'store']);
        Route::put('/users/{akun}', [AkunController::class, 'update']);
        Route::patch('/users/{akun}/status', [AkunController::class, 'updateStatus']);
        Route::post('/users/{akun}/reset-password', [AkunController::class, 'resetPassword']);

        // UC-15 Verifikasi Pembayaran
        Route::get('/payment-verifications', [PaymentVerificationController::class, 'index']);
        Route::get('/payment-verifications/{id}', [PaymentVerificationController::class, 'show'])->where('id', $kodeBooking);
        Route::post('/payment-verifications/{id}/approve', [PaymentVerificationController::class, 'approve'])->where('id', $kodeBooking);
        Route::post('/payment-verifications/{id}/reject', [PaymentVerificationController::class, 'reject'])->where('id', $kodeBooking);

        // UC-13 Laporan pendapatan (seluruh sistem)
        Route::get('/reports/revenue', [RevenueReportController::class, 'admin']);
    });
});
