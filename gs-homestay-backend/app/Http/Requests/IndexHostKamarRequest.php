<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** UC-10: GET /api/host/rooms?homestay_id=&per_page=&page= */
class IndexHostKamarRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'homestay_id' => [
                'nullable', 'integer',
                Rule::exists('homestay', 'id_homestay')->where('id_akun', $this->user()->id_akun),
            ],
            'per_page' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'homestay_id.exists' => 'Homestay tidak ditemukan.',
        ]);
    }
}
