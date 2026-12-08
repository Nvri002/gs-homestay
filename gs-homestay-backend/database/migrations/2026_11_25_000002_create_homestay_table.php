<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identik dengan tabel `homestay` di gs_homestay.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('homestay', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->integer('id_homestay', true);
            $table->integer('id_akun');
            $table->string('nama', 100);
            $table->text('alamat');
            $table->text('deskripsi')->nullable();
            $table->text('fasilitas')->nullable();
            $table->string('nomor_kontak', 20)->nullable();
            $table->string('foto', 255)->nullable();
            $table->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif');

            $table->foreign('id_akun', 'fk_homestay_akun')
                ->references('id_akun')->on('akun')
                ->onUpdate('cascade')->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homestay');
    }
};
