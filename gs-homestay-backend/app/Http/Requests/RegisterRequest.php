<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** UC-01 Registrasi Tamu: POST /api/register */
class RegisterRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:100', Rule::unique('akun', 'email')],
            'phone' => ['required', 'string', 'regex:/^[0-9]+$/', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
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
