<?php

namespace App\Http\Requests;

use App\Support\Katalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** UC-12: GET /api/host/availability?month=YYYY-MM&homestay_id=&room_type= */
class KalenderRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('room_type'))) {
            $this->merge(['room_type' => strtolower(trim($this->input('room_type')))]);
        }
    }

    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'homestay_id' => [
                'nullable', 'integer',
                Rule::exists('homestay', 'id_homestay')->where('id_akun', $this->user()->id_akun),
            ],
            'room_type' => ['nullable', 'string', Rule::in(Katalog::ROOM_TYPES)],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'month.date_format' => 'Format bulan harus YYYY-MM, contoh 2026-11.',
            'homestay_id.exists' => 'Homestay tidak ditemukan.',
        ]);
    }

    /** Bulan yang diminta dalam format Y-m (bawaan: bulan berjalan) */
    public function bulan(): string
    {
        return $this->filled('month') ? (string) $this->input('month') : Carbon::now()->format('Y-m');
    }
}
