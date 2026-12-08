<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Body { "reason": "..." } untuk penolakan:
 *   POST /api/host/bookings/{id}/reject               (Host menolak reservasi)
 *   POST /api/admin/payment-verifications/{id}/reject (Pengawas menolak pembayaran)
 */
class AlasanPenolakanRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $this->merge(['reason' => trim($this->input('reason'))]);
        }
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.max' => 'Alasan penolakan maksimal :max karakter.',
        ]);
    }

    public function alasan(): string
    {
        return (string) $this->validated('reason');
    }
}
