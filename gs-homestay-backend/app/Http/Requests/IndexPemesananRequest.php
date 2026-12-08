<?php

namespace App\Http\Requests;

use App\Enums\StatusPemesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** UC-08: GET /api/bookings?status=a,b&per_page=&page= (status boleh satu nilai atau csv) */
class IndexPemesananRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', 'max:200'],
            'per_page' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return $this->pesanBawaan();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if (! $this->filled('status')) {
                return;
            }

            $hasil = StatusPemesanan::parseApiList((string) $this->input('status'));
            if ($hasil['invalid'] !== []) {
                $v->errors()->add(
                    'status',
                    'Status tidak valid: '.implode(', ', $hasil['invalid']).'. Nilai yang diizinkan: '
                    .implode(', ', StatusPemesanan::apiValues()).'.'
                );
            }
        });
    }

    /** @return StatusPemesanan[] daftar status yang diminta (kosong = semua) */
    public function statusDiminta(): array
    {
        return $this->filled('status') ? StatusPemesanan::parseApiList((string) $this->input('status'))['valid'] : [];
    }
}
