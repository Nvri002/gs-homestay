<?php

namespace App\Http\Requests;

use App\Enums\Peran;
use App\Enums\StatusAktif;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** UC-14: GET /api/admin/users?search=&role=&status=&per_page=&page= */
class IndexAkunRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', Rule::in(Peran::apiValues())],
            'status' => ['nullable', 'string', Rule::in(StatusAktif::apiValues())],
            'per_page' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return $this->pesanBawaan();
    }

    /** per_page: bawaan 10, dibatasi 1..100 (nilai di luar rentang dipotong, bukan ditolak) */
    public function perPage(): int
    {
        return min(max((int) $this->input('per_page', 10), 1), 100);
    }
}
