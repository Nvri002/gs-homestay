<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * UC-14 Ubah data akun: PUT /api/admin/users/{akun}
 * Hanya nama, email, dan telepon. Peran/status/kata sandi tidak dapat diubah lewat endpoint ini.
 */
class UpdateAkunRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        }
    }

    public function rules(): array
    {
        $akun = $this->route('akun');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:100',
                Rule::unique('akun', 'email')->ignore($akun?->getKey(), 'id_akun'),
            ],
            'phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'phone.regex' => 'Nomor HP hanya boleh berisi angka.',
            'email.unique' => 'Email sudah terdaftar.',
        ]);
    }
}
