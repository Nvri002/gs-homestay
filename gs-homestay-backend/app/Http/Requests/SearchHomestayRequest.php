<?php

namespace App\Http\Requests;

use App\Support\ApiResponse;
use App\Support\Katalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * UC-03 / UC-05: GET /api/homestays
 * check_in & check_out opsional, tetapi keduanya harus dikirim bersamaan.
 * Filter kamar (guests, min_price, max_price, room_type, facilities[]) berlaku bila dikirim.
 */
class SearchHomestayRequest extends FormRequest
{
    use PakaiRentangTanggal;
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
            'check_in' => ['nullable', 'date_format:Y-m-d', 'required_with:check_out', 'after_or_equal:today'],
            'check_out' => ['nullable', 'date_format:Y-m-d', 'required_with:check_in', 'after:check_in'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:100'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'room_type' => ['nullable', 'string', Rule::in(Katalog::ROOM_TYPES)],
            'facilities' => ['nullable', 'array'],
            'facilities.*' => ['string', Rule::in(Katalog::FACILITIES)],
            'per_page' => ['nullable', 'integer'],
            'page' => ['nullable', 'integer'],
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->filled('min_price') && $this->filled('max_price')
                && (float) $this->input('max_price') < (float) $this->input('min_price')) {
                $v->errors()->add('max_price', 'Harga maksimal tidak boleh kurang dari harga minimal.');
            }
        });
    }

    /**
     * Filter kamar yang dinormalisasi.
     *
     * @return array{guests: ?int, min_price: float|int|null, max_price: float|int|null, room_type: ?string, facilities: string[]}
     */
    public function filterKamar(): array
    {
        return [
            'guests' => $this->jumlahTamu(),
            'min_price' => $this->filled('min_price') ? (float) $this->input('min_price') : null,
            'max_price' => $this->filled('max_price') ? (float) $this->input('max_price') : null,
            'room_type' => $this->filled('room_type') ? strtolower((string) $this->input('room_type')) : null,
            'facilities' => array_values(array_unique((array) $this->input('facilities', []))),
        ];
    }

    public function perPage(): int
    {
        return ApiResponse::perPage($this);
    }
}
