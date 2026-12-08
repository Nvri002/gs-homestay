<?php

namespace App\Models\Concerns;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * Datetime pada JSON memakai ISO 8601 dengan offset zona waktu aplikasi,
 * mis. 2026-10-19T09:30:00+07:00 (bukan UTC "Z" bawaan Laravel).
 */
trait SerializesIsoDates
{
    protected function serializeDate(DateTimeInterface $date): string
    {
        return Carbon::instance($date)
            ->setTimezone(config('app.timezone'))
            ->toIso8601String();
    }
}
