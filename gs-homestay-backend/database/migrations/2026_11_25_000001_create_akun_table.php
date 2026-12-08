<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Identik dengan tabel `akun` di gs_homestay.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akun', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_general_ci';

            $table->integer('id_akun', true);               // INT AUTO_INCREMENT PRIMARY KEY
            $table->string('nama_lengkap', 100);
            $table->string('email', 100);
            $table->string('nomor_telepon', 20)->nullable();
            $table->string('kata_sandi', 255);
            $table->enum('peran', ['Tamu', 'Host', 'Pengawas Sistem']);
            $table->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif');

            $table->unique('email', 'email');               // email ... UNIQUE (indeks bernama "email")
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akun');
    }
};
