<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identik dengan tabel `bukti_pembayaran` di gs_homestay.sql (relasi 1 : 0..1 lewat kode_booking UNIQUE).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bukti_pembayaran', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->integer('id_bukti', true);
            $table->string('kode_booking', 20);
            $table->string('nama_berkas', 255);
            $table->string('format_berkas', 10);
            $table->integer('ukuran_berkas');
            $table->dateTime('waktu_unggah');

            $table->unique('kode_booking', 'kode_booking');  // kode_booking ... UNIQUE
            $table->foreign('kode_booking', 'fk_bukti_pemesanan')
                ->references('kode_booking')->on('pemesanan')
                ->onUpdate('cascade')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bukti_pembayaran');
    }
};
