<?php

namespace App\Http\Resources;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Format JSON pemesanan bersama (STEP 5, dipakai ulang di STEP 6).
 * Relasi yang harus dimuat: kamar.homestay, tamu, pemverifikasi, buktiPembayaran
 * (gunakan Pemesanan::query()->with(BookingResource::RELASI) / ->load(BookingResource::RELASI)).
 *
 * @mixin \App\Models\Pemesanan
 */
class BookingResource extends JsonResource
{
    public const RELASI = ['kamar.homestay', 'tamu', 'pemverifikasi', 'buktiPembayaran'];

    public function toArray(Request $request): array
    {
        $kamar = $this->kamar;
        $homestay = $kamar?->homestay;
        $tamu = $this->tamu;
        $bukti = $this->buktiPembayaran;

        return [
            'id' => $this->kode_booking,
            'code' => $this->kode_booking,
            'status' => $this->status_api,
            'homestay' => [
                'id' => (int) $homestay?->id_homestay,
                'name' => $homestay?->nama,
                'address' => $homestay?->alamat,
            ],
            'room' => [
                'id' => (int) $kamar?->id_kamar,
                'name' => $kamar?->nama_kamar,
                'room_type' => $kamar?->tipe_kamar,
                'capacity' => (int) $kamar?->kapasitas,
            ],
            'guest' => [
                'id' => (int) $tamu?->id_akun,
                'name' => $tamu?->nama_lengkap,
                'email' => $tamu?->email,
                'phone' => $tamu?->nomor_telepon,
            ],
            'check_in' => $this->tanggal_check_in?->format('Y-m-d'),
            'check_out' => $this->tanggal_check_out?->format('Y-m-d'),
            'nights' => (int) $this->jumlah_malam,
            'guest_count' => (int) $this->jumlah_tamu,
            'notes' => $this->catatan_khusus,
            'price_per_night' => (int) $this->harga_per_malam,
            'total_price' => (int) $this->total_biaya,
            'payment_deadline' => self::iso($this->batas_waktu_pembayaran),
            'payment_instruction' => [
                'bank' => config('payment.instruction.bank'),
                'account_number' => (string) config('payment.instruction.account_number'),
                'account_name' => config('payment.instruction.account_name'),
            ],
            'payment_proof' => $bukti === null ? null : [
                'has_proof' => true,
                'file_name' => $bukti->nama_berkas,
                'mime_type' => $bukti->mime_type,
                'uploaded_at' => self::iso($bukti->waktu_unggah),
            ],
            'rejection_reason' => $this->rejection_reason,
            'verified_by' => $this->pemverifikasi?->nama_lengkap,
            'verified_at' => self::iso($this->verified_at),
            'confirmed_at' => self::iso($this->confirmed_at),
            'created_at' => self::iso($this->created_at),
        ];
    }

    /** ISO 8601 dengan offset zona waktu aplikasi, mis. 2026-10-19T09:30:00+07:00 */
    public static function iso(?CarbonInterface $waktu): ?string
    {
        return $waktu?->copy()->setTimezone(config('app.timezone'))->toIso8601String();
    }
}
