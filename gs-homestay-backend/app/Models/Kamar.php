<?php

namespace App\Models;

use App\Enums\StatusAktif;
use App\Support\DaftarKoma;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Tabel `kamar` (identik dengan gs_homestay.sql).
 *
 * Pemetaan JSON API: nama_kamar -> name, tipe_kamar -> room_type (standard|deluxe|family),
 * kapasitas -> capacity, harga_per_malam -> price_per_night, fasilitas -> facilities (array),
 * foto -> photos (array URL), status -> status. Tabel kamar TIDAK punya kolom deskripsi
 * (gs_homestay.sql FINAL), sehingga `description` selalu "".
 */
class Kamar extends Model
{
    public const DIR_FOTO = 'kamar';

    protected $table = 'kamar';

    protected $primaryKey = 'id_kamar';

    public $timestamps = false;

    protected $fillable = [
        'id_homestay',
        'nama_kamar',
        'tipe_kamar',
        'kapasitas',
        'harga_per_malam',
        'fasilitas',
        'foto',
        'status',
    ];

    protected $casts = [
        'kapasitas' => 'integer',
        'harga_per_malam' => 'integer', // DECIMAL(12,2) rupiah bulat -> angka di JSON
        'status' => StatusAktif::class,
    ];

    // ---- Relasi ----

    public function homestay(): BelongsTo
    {
        return $this->belongsTo(Homestay::class, 'id_homestay', 'id_homestay');
    }

    public function pemesanan(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'id_kamar', 'id_kamar');
    }

    // ---- Accessor/mutator pemetaan ----

    /** tipe_kamar selalu disimpan huruf kecil: standard | deluxe | family */
    protected function tipeKamar(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => strtolower(trim($value)),
        );
    }

    protected function roomType(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => $attrs['tipe_kamar'] ?? null,
        );
    }

    /** Tabel kamar tidak punya kolom deskripsi -> selalu string kosong */
    protected function description(): Attribute
    {
        return Attribute::make(get: fn () => '');
    }

    protected function facilities(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => DaftarKoma::keArray($attrs['fasilitas'] ?? null),
            set: fn (array $value) => ['fasilitas' => DaftarKoma::keTeks($value)],
        );
    }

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

    protected function photos(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => array_map(
                fn (string $nama) => Storage::disk('public')->url(self::DIR_FOTO.'/'.$nama),
                DaftarKoma::keArray($attrs['foto'] ?? null)
            ),
        );
    }

    protected function statusApi(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => $this->status?->api(),
            set: fn (string $value) => ['status' => StatusAktif::fromApi($value)->value],
        );
    }

    // ---- Scope (dipakai pencarian di STEP 4) ----

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('kamar.status', StatusAktif::Aktif->value);
    }

    public function scopeTipe(Builder $query, string $tipe): Builder
    {
        return $query->where('kamar.tipe_kamar', strtolower(trim($tipe)));
    }

    public function scopeKapasitasMin(Builder $query, int $jumlahTamu): Builder
    {
        return $query->where('kamar.kapasitas', '>=', $jumlahTamu);
    }

    /** Rentang harga per malam (batas boleh null) */
    public function scopeHarga(Builder $query, int|float|null $min, int|float|null $maks): Builder
    {
        if ($min !== null) {
            $query->where('kamar.harga_per_malam', '>=', $min);
        }
        if ($maks !== null) {
            $query->where('kamar.harga_per_malam', '<=', $maks);
        }

        return $query;
    }

    /** Kamar harus memiliki SEMUA fasilitas yang diminta (FIND_IN_SET pada teks dipisah koma) */
    public function scopeFasilitas(Builder $query, array $daftar): Builder
    {
        foreach ($daftar as $fasilitas) {
            $query->whereRaw('FIND_IN_SET(?, kamar.fasilitas) > 0', [$fasilitas]);
        }

        return $query;
    }

    /** Kamar yang tidak punya pemesanan penahan pada rentang tanggal (hari check-out kosong) */
    public function scopeTersedia(Builder $query, Carbon|string $checkIn, Carbon|string $checkOut): Builder
    {
        return $query->whereDoesntHave('pemesanan', function (Builder $p) use ($checkIn, $checkOut) {
            $p->menahanKamar()->bentrokTanggal($checkIn, $checkOut);
        });
    }
}
