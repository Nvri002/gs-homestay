<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** UC-05: GET /api/rooms/{kamar}/availability?check_in&check_out&guests */
class RoomAvailabilityRequest extends FormRequest
{
    use PakaiRentangTanggal;
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'check_in.after_or_equal' => 'Tanggal check-in tidak boleh sebelum hari ini.',
            'check_out.after' => 'Tanggal check-out harus setelah tanggal check-in.',
            'guests.min' => 'Jumlah tamu minimal 1.',
        ]);
    }
}
