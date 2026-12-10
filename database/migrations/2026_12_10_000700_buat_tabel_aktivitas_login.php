<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aktivitas_login', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->string('nama_pengguna');
            $table->string('email')->nullable()->index();
            // developer | admin | pimpinan | guru | siswa
            $table->string('peran', 20)->nullable()->index();
            // berhasil | keluar | gagal
            $table->string('status', 20)->default('berhasil')->index();
            $table->string('alamat_ip', 45)->nullable();
            $table->string('peramban', 120)->nullable();
            $table->text('agen_pengguna')->nullable();
            $table->timestamp('waktu_aktivitas')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aktivitas_login');
    }
};
