<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * UC-13: GET /api/host/reports/revenue dan GET /api/admin/reports/revenue
 *   period=daily   -> date=YYYY-MM-DD
 *   period=monthly -> month=YYYY-MM
 *   period=range   -> start_date=YYYY-MM-DD & end_date=YYYY-MM-DD (end_date >= start_date)
 * Khusus admin: host_id (opsional; harus akun berperan Host).
 */
class LaporanPendapatanRequest extends FormRequest
{
    use PesanValidasi;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $aturan = [
            'period' => ['required', 'string', Rule::in(['daily', 'monthly', 'range'])],
            'date' => ['nullable', 'required_if:period,daily', 'date_format:Y-m-d'],
            'month' => ['nullable', 'required_if:period,monthly', 'date_format:Y-m'],
            'start_date' => ['nullable', 'required_if:period,range', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'required_if:period,range', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ];

        if ($this->is('api/admin/*')) {
            $aturan['host_id'] = [
                'nullable', 'integer',
                Rule::exists('akun', 'id_akun')->where('peran', 'Host'),
            ];
        }

        return $aturan;
    }

    public function messages(): array
    {
        return array_merge($this->pesanBawaan(), [
            'period.required' => 'Periode wajib dipilih (daily, monthly, atau range).',
            'period.in' => 'Periode harus daily, monthly, atau range.',
            'month.date_format' => 'Format bulan harus YYYY-MM, contoh 2026-11.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
            'host_id.exists' => 'Host tidak ditemukan.',
        ]);
    }
}
