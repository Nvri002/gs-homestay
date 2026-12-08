<?php

namespace App\Models;

use App\Enums\StatusAktif;
use App\Support\DaftarKoma;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Tabel `homestay` (identik dengan gs_homestay.sql).
 *
 * Pemetaan JSON API: nama -> name, alamat -> address, deskripsi -> description,
 * fasilitas -> facilities (array), nomor_kontak -> contact_phone,
 * foto -> photos (array URL) + cover_photo, status -> status (aktif|nonaktif).
 *
 * `foto` : nama berkas pendek dipisah koma ("h1_1.jpg,h1_2.jpg"),
 *          tersimpan di disk public folder homestay/.
 * `fasilitas` : nilai dipisah koma tanpa spasi ("WiFi,Parkir,Dapur Bersama").
 */
class Homestay extends Model
{
    public const DIR_FOTO = 'homestay';

    protected $table = 'homestay';

    protected $primaryKey = 'id_homestay';

    public $timestamps = false;

    protected $fillable = [
        'id_akun',
        'nama',
        'alamat',
        'deskripsi',
        'fasilitas',
        'nomor_kontak',
        'foto',
        'status',
    ];

    protected $casts = [
        'status' => StatusAktif::class,
    ];

    // ---- Relasi ----

    public function host(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_akun', 'id_akun');
    }

    public function kamar(): HasMany
    {
        return $this->hasMany(Kamar::class, 'id_homestay', 'id_homestay');
    }

    // ---- Accessor/mutator pemetaan ----

    /** facilities: array <-> teks dipisah koma */
    protected function facilities(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => DaftarKoma::keArray($attrs['fasilitas'] ?? null),
            set: fn (array $value) => ['fasilitas' => DaftarKoma::keTeks($value)],
        );
    }

    /** photo_files: array nama berkas <-> teks dipisah koma (maks 255 karakter) */
    protected function photoFiles(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => DaftarKoma::keArray($attrs['foto'] ?? null),
            set: function (array $value) {
                $teks = DaftarKoma::keTeks($value);
                if ($teks !== null && strlen($teks) > 255) {
                    throw new \InvalidArgumentException('Daftar foto melebihi 255 karakter (batas kolom foto).');
                }

                return ['foto' => $teks];
            },
        );
    }

    /** photos: array URL foto (disk public) */
    protected function photos(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => array_map(
                fn (string $nama) => Storage::disk('public')->url(self::DIR_FOTO.'/'.$nama),
                DaftarKoma::keArray($attrs['foto'] ?? null)
            ),
        );
    }

    protected function coverPhoto(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => $this->photos[0] ?? null,
        );
    }

    protected function statusApi(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => $this->status?->api(),
            set: fn (string $value) => ['status' => StatusAktif::fromApi($value)->value],
        );
    }

    // ---- Scope ----

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('homestay.status', StatusAktif::Aktif->value);
    }

    public function scopeMilikHost(Builder $query, int $idAkun): Builder
    {
        return $query->where('homestay.id_akun', $idAkun);
    }
}
