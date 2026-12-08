<?php

namespace App\Http\Requests;

use App\Enums\StatusAktif;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** UC-14 Aktifkan/Nonaktifkan: PATCH /api/admin/users/{akun}/status  body {"status": "aktif|nonaktif"} */
class UpdateStatusAkunRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(StatusAktif::apiValues())],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'status.in' => 'Status harus aktif atau nonaktif.',
        ]);
    }
}
