<?php

namespace App\Models;

use App\Models\Concerns\SerializesIsoDates;
use App\Support\Katalog;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Tabel `bukti_pembayaran` (identik dengan gs_homestay.sql), relasi 1 : 0..1 ke pemesanan
 * lewat kode_booking (UNIQUE).
 *
 * Berkas disimpan di disk PRIVAT ('local') dengan pola:
 *     payment_proofs/{kode_booking}.{format_berkas}
 * format_berkas berisi jpg | png | pdf (VARCHAR(10)); mime_type diturunkan di accessor.
 * Tidak ada kolom path: lokasi selalu dihitung dari kode_booking + format_berkas.
 */
class BuktiPembayaran extends Model
{
    public const DISK = 'local';

    public const DIR = 'payment_proofs';

    use SerializesIsoDates;

    protected $table = 'bukti_pembayaran';

    protected $primaryKey = 'id_bukti';

    public $timestamps = false;

    protected $fillable = [
        'kode_booking',
        'nama_berkas',
        'format_berkas',
        'ukuran_berkas',
        'waktu_unggah',
    ];

    protected $casts = [
        'ukuran_berkas' => 'integer', // byte
        'waktu_unggah' => 'datetime',
    ];

    public static function pathUntuk(string $kodeBooking, string $format): string
    {
        return self::DIR.'/'.$kodeBooking.'.'.strtolower($format);
    }

    /** 'image/jpeg' -> 'jpg', 'image/png' -> 'png', 'application/pdf' -> 'pdf' (null jika tidak diizinkan) */
    public static function formatDariMime(string $mime): ?string
    {
        $format = array_search(strtolower($mime), Katalog::PROOF_FORMATS, true);

        return $format === false ? null : $format;
    }

    // ---- Relasi ----

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'kode_booking', 'kode_booking');
    }

    // ---- Accessor pemetaan ke JSON API payment_proof ----

    /** Lokasi relatif berkas di disk privat */
    protected function path(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => self::pathUntuk($attrs['kode_booking'], $attrs['format_berkas']),
        );
    }

    /** mime_type: image/jpeg | image/png | application/pdf */
    protected function mimeType(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => Katalog::PROOF_FORMATS[strtolower($attrs['format_berkas'] ?? '')]
                ?? 'application/octet-stream',
        );
    }

    protected function fileName(): Attribute
    {
        return Attribute::make(get: fn ($value, array $attrs) => $attrs['nama_berkas'] ?? null);
    }

    protected function uploadedAt(): Attribute
    {
        return Attribute::make(get: fn () => $this->waktu_unggah);
    }

    public function fileTersedia(): bool
    {
        return Storage::disk(self::DISK)->exists($this->path);
    }
}
