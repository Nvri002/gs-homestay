<?php

namespace App\Models;

use App\Enums\StatusPemesanan;
use App\Models\Concerns\SerializesIsoDates;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * Tabel `pemesanan` (identik dengan gs_homestay.sql).
 * Primary key = kode_booking (string, non-incrementing). Nilainya dipakai sebagai
 * `id` sekaligus `code` pada JSON API dan sebagai parameter {id} pada route
 * (route model binding memakai primary key => kode_booking).
 *
 * Status dipetakan 1-ke-1 ke ENUM gs_homestay.sql FINAL (lihat StatusPemesanan).
 * Ubah status HANYA lewat method set*() di bawah agar kolom pendukung (pemverifikasi, waktu, alasan)
 * selalu konsisten dengan status.
 */
class Pemesanan extends Model
{
    use SerializesIsoDates;

    /** Batas waktu pembayaran sejak pemesanan dibuat */
    public const BATAS_PEMBAYARAN_JAM = 24;

    protected $table = 'pemesanan';

    protected $primaryKey = 'kode_booking';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'kode_booking',
        'id_kamar',
        'id_akun',
        'id_pemverifikasi',
        'tanggal_check_in',
        'tanggal_check_out',
        'jumlah_tamu',
        'catatan_khusus',
        'jumlah_malam',
        'harga_per_malam',
        'total_biaya',
        'status',
        'batas_waktu_pembayaran',
        'alasan_penolakan',
        'waktu_verifikasi',
        'waktu_konfirmasi',
    ];

    protected $casts = [
        'tanggal_check_in' => 'date:Y-m-d',
        'tanggal_check_out' => 'date:Y-m-d',
        'jumlah_tamu' => 'integer',
        'jumlah_malam' => 'integer',
        'harga_per_malam' => 'integer',
        'total_biaya' => 'integer',
        'batas_waktu_pembayaran' => 'datetime',
        'waktu_verifikasi' => 'datetime',
        'waktu_konfirmasi' => 'datetime',
    ];

    // ---- Kode booking ----

    /** Format GSH-YYYYMMDD-XXXX, contoh GSH-20261019-0007 */
    public static function formatKode(CarbonInterface|\DateTimeInterface $tanggal, int $urut): string
    {
        return 'GSH-'.$tanggal->format('Ymd').'-'.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
    }

    // ---- Relasi ----

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'id_kamar', 'id_kamar');
    }

    /** Tamu yang membuat pesanan */
    public function tamu(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_akun', 'id_akun');
    }

    /** Pengawas Sistem yang memverifikasi (null sebelum diverifikasi) */
    public function pemverifikasi(): BelongsTo
    {
        return $this->belongsTo(Akun::class, 'id_pemverifikasi', 'id_akun');
    }

    public function buktiPembayaran(): HasOne
    {
        return $this->hasOne(BuktiPembayaran::class, 'kode_booking', 'kode_booking');
    }

    // ---- Accessor pemetaan ke JSON API ----

    /** Enum status API (menunggu_pembayaran ... ditolak) */
    protected function statusEnum(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => StatusPemesanan::fromDb($attrs['status'] ?? null),
        );
    }

    /** String status API */
    protected function statusApi(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => $this->status_enum?->api(),
        );
    }

    /** rejection_reason: hanya terisi untuk pembayaran_ditolak dan ditolak */
    protected function rejectionReason(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attrs) => in_array(
                $this->status_enum,
                [StatusPemesanan::PembayaranDitolak, StatusPemesanan::Ditolak],
                true
            ) ? ($attrs['alasan_penolakan'] ?? null) : null,
        );
    }

    /** verified_at: waktu_verifikasi */
    protected function verifiedAt(): Attribute
    {
        return Attribute::make(get: fn () => $this->waktu_verifikasi);
    }

    /** confirmed_at: hanya untuk status terkonfirmasi (pada 'ditolak' waktu_konfirmasi = waktu penolakan Host) */
    protected function confirmedAt(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->status_enum === StatusPemesanan::Terkonfirmasi ? $this->waktu_konfirmasi : null,
        );
    }

    /** created_at diturunkan: batas_waktu_pembayaran - 24 jam (tabel tidak punya kolom created_at) */
    protected function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->batas_waktu_pembayaran?->copy()->subHours(self::BATAS_PEMBAYARAN_JAM),
        );
    }

    // ---- Transisi status (hanya mengubah atribut; panggil ->save() sendiri di dalam transaksi) ----

    /** Setelah Tamu mengunggah (ulang) bukti: bersihkan jejak penolakan/verifikasi sebelumnya */
    public function setMenungguVerifikasi(): static
    {
        $this->status = StatusPemesanan::MenungguVerifikasi->dbValue();
        $this->alasan_penolakan = null;
        $this->id_pemverifikasi = null;
        $this->waktu_verifikasi = null;
        $this->waktu_konfirmasi = null;

        return $this;
    }

    public function setTerverifikasi(Akun $pengawas, ?CarbonInterface $waktu = null): static
    {
        $this->status = StatusPemesanan::PembayaranTerverifikasi->dbValue();
        $this->id_pemverifikasi = $pengawas->getKey();
        $this->waktu_verifikasi = $waktu ?? now();
        $this->alasan_penolakan = null;
        $this->waktu_konfirmasi = null;

        return $this;
    }

    /** Penolakan Pengawas => pembayaran_ditolak ('Pembayaran Ditolak'; waktu_konfirmasi dikosongkan) */
    public function setPembayaranDitolak(Akun $pengawas, string $alasan, ?CarbonInterface $waktu = null): static
    {
        $this->status = StatusPemesanan::PembayaranDitolak->dbValue();
        $this->id_pemverifikasi = $pengawas->getKey();
        $this->waktu_verifikasi = $waktu ?? now();
        $this->alasan_penolakan = $alasan;
        $this->waktu_konfirmasi = null;

        return $this;
    }

    public function setTerkonfirmasi(?CarbonInterface $waktu = null): static
    {
        $this->status = StatusPemesanan::Terkonfirmasi->dbValue();
        $this->waktu_konfirmasi = $waktu ?? now();
        $this->alasan_penolakan = null;

        return $this;
    }

    /** Penolakan Host => ditolak ('Ditolak'; waktu_konfirmasi mencatat waktu penolakan) */
    public function setDitolakHost(string $alasan, ?CarbonInterface $waktu = null): static
    {
        $this->status = StatusPemesanan::Ditolak->dbValue();
        $this->waktu_konfirmasi = $waktu ?? now();
        $this->alasan_penolakan = $alasan;

        return $this;
    }

    // ---- Scope ----

    /** Terbaru dulu: kode_booking DESC (GSH-YYYYMMDD-XXXX terurut menurut tanggal lalu nomor) */
    public function scopeTerbaru(Builder $query): Builder
    {
        return $query->orderByDesc('kode_booking');
    }

    /**
     * Filter status API; menerima StatusPemesanan, array (enum/string), atau csv "a,b".
     * Pemetaan 1-ke-1 ke nilai ENUM kolom status.
     */
    public function scopeStatusApi(Builder $query, StatusPemesanan|array|string $status): Builder
    {
        if ($status instanceof StatusPemesanan) {
            $kasus = [$status];
        } elseif (is_array($status)) {
            $kasus = array_map(
                fn ($s) => $s instanceof StatusPemesanan ? $s : StatusPemesanan::from($s),
                $status
            );
        } else {
            $kasus = StatusPemesanan::parseApiList($status)['valid'];
        }

        if ($kasus === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereIn('pemesanan.status', array_map(fn (StatusPemesanan $k) => $k->dbValue(), $kasus));
    }

    /**
     * Pemesanan yang menahan/memesan kamar (kalender: Ditahan & Terpesan):
     *  - Menunggu Verifikasi, Pembayaran Terverifikasi, Terkonfirmasi
     *  - Pembayaran Ditolak -> Tamu masih boleh unggah ulang bukti
     *  - Menunggu Pembayaran selama batas_waktu_pembayaran belum lewat
     * 'Ditolak' (oleh Host) dan 'Dibatalkan' tidak menahan kamar.
     */
    public function scopeMenahanKamar(Builder $query, ?CarbonInterface $sekarang = null): Builder
    {
        $sekarang ??= now();

        return $query->where(function (Builder $w) use ($sekarang) {
            $w->whereIn('pemesanan.status', [
                'Menunggu Verifikasi',
                'Pembayaran Terverifikasi',
                'Pembayaran Ditolak',
                'Terkonfirmasi',
            ])->orWhere(function (Builder $x) use ($sekarang) {
                $x->where('pemesanan.status', 'Menunggu Pembayaran')
                    ->where(function (Builder $y) use ($sekarang) {
                        $y->whereNull('pemesanan.batas_waktu_pembayaran')
                            ->orWhere('pemesanan.batas_waktu_pembayaran', '>=', $sekarang);
                    });
            });
        });
    }

    /**
     * Rentang tanggal bertumpuk: check_in_lama < check_out_baru DAN check_out_lama > check_in_baru.
     * (hari check-out suatu pemesanan sudah tersedia untuk check-in berikutnya)
     */
    public function scopeBentrokTanggal(Builder $query, Carbon|string $checkIn, Carbon|string $checkOut): Builder
    {
        $masuk = $checkIn instanceof Carbon ? $checkIn->toDateString() : $checkIn;
        $keluar = $checkOut instanceof Carbon ? $checkOut->toDateString() : $checkOut;

        return $query->where('pemesanan.tanggal_check_in', '<', $keluar)
            ->where('pemesanan.tanggal_check_out', '>', $masuk);
    }

    /** Reservasi aktif (penghalang menonaktifkan homestay/kamar): menahan kamar & check_out belum lewat */
    public function scopeReservasiAktif(Builder $query, ?CarbonInterface $sekarang = null): Builder
    {
        $sekarang ??= now();

        return $query->menahanKamar($sekarang)
            ->where('pemesanan.tanggal_check_out', '>=', $sekarang->toDateString());
    }

    /** Pemesanan pada homestay milik Host tertentu */
    public function scopeMilikHost(Builder $query, int $idHost): Builder
    {
        return $query->whereHas('kamar.homestay', fn (Builder $h) => $h->where('id_akun', $idHost));
    }
}
