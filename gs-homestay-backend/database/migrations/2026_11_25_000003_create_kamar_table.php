<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identik dengan tabel `kamar` di gs_homestay.sql FINAL (tanpa kolom deskripsi; UNIQUE KEY uq_kamar_nama).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kamar', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->integer('id_kamar', true);
            $table->integer('id_homestay');
            $table->string('nama_kamar', 100);
            $table->string('tipe_kamar', 50);
            $table->integer('kapasitas');
            $table->decimal('harga_per_malam', 12, 2);
            $table->text('fasilitas')->nullable();
            $table->string('foto', 255)->nullable();
            $table->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif');

            $table->unique(['id_homestay', 'nama_kamar'], 'uq_kamar_nama'); // nama/nomor kamar unik per homestay (UC-10)
            $table->foreign('id_homestay', 'fk_kamar_homestay')
                ->references('id_homestay')->on('homestay')
                ->onUpdate('cascade')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kamar');
    }
};
