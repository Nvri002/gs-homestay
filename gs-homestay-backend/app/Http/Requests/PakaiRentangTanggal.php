<?php

namespace App\Http\Requests;

use App\Services\AvailabilityService;
use Illuminate\Support\Carbon;

/** Pembaca rentang tanggal & jumlah tamu yang sudah lolos validasi. */
trait PakaiRentangTanggal
{
    /** @return array{0: Carbon, 1: Carbon, 2: int}|null [masuk, keluar, malam] atau null bila tanggal tidak dikirim */
    public function rentang(): ?array
    {
        if (! $this->filled('check_in') || ! $this->filled('check_out')) {
            return null;
        }

        return AvailabilityService::rentang((string) $this->input('check_in'), (string) $this->input('check_out'));
    }

    public function jumlahTamu(): ?int
    {
        return $this->filled('guests') ? (int) $this->input('guests') : null;
    }
}
