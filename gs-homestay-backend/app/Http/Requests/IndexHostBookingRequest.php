<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/** UC-11: GET /api/host/bookings?status=&homestay_id=&per_page=&page= (status satu nilai atau csv) */
class IndexHostBookingRequest extends IndexPemesananRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'homestay_id' => [
                'nullable', 'integer',
                Rule::exists('homestay', 'id_homestay')->where('id_akun', $this->user()->id_akun),
            ],
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'homestay_id.exists' => 'Homestay tidak ditemukan.',
        ]);
    }
}
