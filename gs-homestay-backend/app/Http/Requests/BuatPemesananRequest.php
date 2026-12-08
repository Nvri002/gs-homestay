<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * UC-06: POST /api/bookings/preview dan POST /api/bookings
 * Body: { room_id, check_in, check_out, guest_count, notes? }
 * Aturan bisnis (kamar aktif, kapasitas, bentrok jadwal) diperiksa di BookingService.
 */
class BuatPemesananRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', Rule::exists('kamar', 'id_kamar')],
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'room_id.exists' => 'Kamar tidak ditemukan.',
            'check_in.after_or_equal' => 'Tanggal check-in tidak boleh sebelum hari ini.',
            'check_out.after' => 'Tanggal check-out harus setelah tanggal check-in.',
            'guest_count.min' => 'Jumlah tamu minimal 1.',
        ]);
    }
}
