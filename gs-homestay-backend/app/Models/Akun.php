<?php

namespace App\Models;

use App\Enums\Peran;
use App\Enums\StatusAktif;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Tabel `akun` (identik dengan gs_homestay.sql).
 *
 * Pemetaan ke JSON API (dilakukan di API Resource, helper tersedia di sini):
 *   nama_lengkap -> name, nomor_telepon -> phone, peran -> role (tamu|host|admin),
 *   status -> status (aktif|nonaktif). kata_sandi tidak pernah dikirim.
 */
class Akun extends Authenticatable
{
    use HasApiTokens;

    protected $table = 'akun';

    protected $primaryKey = 'id_akun';

    public $timestamps = false;

    protected $fillable = [
        'nama_lengkap',
        'email',
        'nomor_telepon',
        'kata_sandi',
        'peran',
        'status',
    ];

    protected $hidden = ['kata_sandi'];

    protected $casts = [
        'peran' => Peran::class,
        'status' => StatusAktif::class,
        'kata_sandi' => 'hashed', // di-hash otomatis saat di-set (Laravel 10.14+/11/12)
    ];

    // ---- Autentikasi: kolom password bernama kata_sandi ----

    public function getAuthPassword()
    {
        return $this->kata_sandi;
    }

    public function getAuthPasswordName(): string
    {
        return 'kata_sandi';
    }

    // ---- Relasi ----

    /** Homestay yang dimiliki (jika Host) */
    public function homestay(): HasMany
    {
        return $this->hasMany(Homestay::class, 'id_akun', 'id_akun');
    }

    /** Pemesanan yang dibuat (jika Tamu) */
    public function pemesanan(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'id_akun', 'id_akun');
    }

    /** Pemesanan yang diverifikasi (jika Pengawas Sistem) */
    public function pemesananDiverifikasi(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'id_pemverifikasi', 'id_akun');
    }

    // ---- Helper peran & status ----

    public function isTamu(): bool
    {
        return $this->peran === Peran::Tamu;
    }

    public function isHost(): bool
    {
        return $this->peran === Peran::Host;
    }

    public function isAdmin(): bool
    {
        return $this->peran === Peran::PengawasSistem;
    }

    public function isAktif(): bool
    {
        return $this->status === StatusAktif::Aktif;
    }

    // ---- Accessor/mutator pemetaan ----

    /** role: 'Pengawas Sistem' <-> 'admin', dst. */
    protected function role(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => $this->peran?->api(),
            set: fn (string $value) => ['peran' => Peran::fromApi($value)->value],
        );
    }

    /** status API: 'Aktif' <-> 'aktif' */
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
        return $query->where('status', StatusAktif::Aktif->value);
    }

    public function scopePeran(Builder $query, Peran $peran): Builder
    {
        return $query->where('peran', $peran->value);
    }
}
