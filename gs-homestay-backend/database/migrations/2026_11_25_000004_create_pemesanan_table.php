<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identik dengan tabel `pemesanan` di gs_homestay.sql FINAL (ENUM status 7 nilai).
 * Primary key: kode_booking (VARCHAR(20)). ENUM 'Dibatalkan' tetap ada (tidak dipakai alur bisnis).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemesanan', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->string('kode_booking', 20)->primary();
            $table->integer('id_kamar');
            $table->integer('id_akun');
            $table->integer('id_pemverifikasi')->nullable();
            $table->date('tanggal_check_in');
            $table->date('tanggal_check_out');
            $table->integer('jumlah_tamu');
            $table->text('catatan_khusus')->nullable();
            $table->integer('jumlah_malam');
            $table->decimal('harga_per_malam', 12, 2);
            $table->decimal('total_biaya', 14, 2);
            $table->enum('status', [
                'Menunggu Pembayaran',
                'Menunggu Verifikasi',
                'Pembayaran Ditolak',
                'Pembayaran Terverifikasi',
                'Terkonfirmasi',
                'Ditolak',
                'Dibatalkan',
            ])->default('Menunggu Pembayaran');
            $table->dateTime('batas_waktu_pembayaran')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->dateTime('waktu_verifikasi')->nullable();
            $table->dateTime('waktu_konfirmasi')->nullable();

            $table->foreign('id_kamar', 'fk_pemesanan_kamar')
                ->references('id_kamar')->on('kamar')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('id_akun', 'fk_pemesanan_tamu')
                ->references('id_akun')->on('akun')
                ->onUpdate('cascade')->onDelete('restrict');
            $table->foreign('id_pemverifikasi', 'fk_pemesanan_pemverifikasi')
                ->references('id_akun')->on('akun')
                ->onUpdate('cascade')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemesanan');
    }
};
