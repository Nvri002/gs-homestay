<?php

namespace App\Services;

use App\Models\Pemesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * UC-13: laporan pendapatan dari pemesanan berstatus Terkonfirmasi yang tanggal check-in-nya
 * berada dalam periode (batas awal dan akhir termasuk).
 */
class LaporanPendapatanService
{
    private const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * @return array{period: string, label: string, total_revenue: int, total_bookings: int, items: array<int,array<string,mixed>>}
     */
    public function susun(Request $request, ?int $idHost): array
    {
        [$awal, $akhir, $label] = $this->periode($request);

        $baris = Pemesanan::query()
            ->where('pemesanan.status', 'Terkonfirmasi')
            ->whereBetween('pemesanan.tanggal_check_in', [$awal->toDateString(), $akhir->toDateString()])
            ->when($idHost !== null, fn ($q) => $q->milikHost($idHost))
            ->with(['kamar.homestay.host', 'tamu'])
            ->orderBy('pemesanan.tanggal_check_in')
            ->orderBy('pemesanan.kode_booking')
            ->get();

        $items = $baris->map(fn (Pemesanan $p) => [
            'booking_id' => $p->kode_booking,
            'code' => $p->kode_booking,
            'homestay' => $p->kamar?->homestay?->nama,
            'room' => $p->kamar?->nama_kamar,
            'host_name' => $p->kamar?->homestay?->host?->nama_lengkap,
            'guest_name' => $p->tamu?->nama_lengkap,
            'check_in' => $p->tanggal_check_in->format('Y-m-d'),
            'check_out' => $p->tanggal_check_out->format('Y-m-d'),
            'nights' => (int) $p->jumlah_malam,
            'total_price' => (int) $p->total_biaya,
        ])->values()->all();

        return [
            'period' => (string) $request->input('period'),
            'label' => $label,
            'total_revenue' => (int) $baris->sum(fn (Pemesanan $p) => (int) $p->total_biaya),
            'total_bookings' => count($items),
            'items' => $items,
        ];
    }

    /** @return array{0: Carbon, 1: Carbon, 2: string} [awal, akhir, label] */
    private function periode(Request $request): array
    {
        switch ($request->input('period')) {
            case 'daily':
                $hari = Carbon::createFromFormat('Y-m-d', (string) $request->input('date'))->startOfDay();

                return [$hari, $hari->copy(), $this->tanggal($hari)];

            case 'monthly':
                $awal = Carbon::createFromFormat('Y-m-d', $request->input('month').'-01')->startOfDay();

                return [$awal, $awal->copy()->endOfMonth()->startOfDay(), self::BULAN[$awal->month].' '.$awal->year];

            default: // range
                $awal = Carbon::createFromFormat('Y-m-d', (string) $request->input('start_date'))->startOfDay();
                $akhir = Carbon::createFromFormat('Y-m-d', (string) $request->input('end_date'))->startOfDay();

                return [$awal, $akhir, $this->tanggal($awal).' – '.$this->tanggal($akhir)];
        }
    }

    private function tanggal(Carbon $t): string
    {
        return $t->day.' '.self::BULAN[$t->month].' '.$t->year;
    }
}
