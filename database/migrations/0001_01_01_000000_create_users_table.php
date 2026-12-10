<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel akun pengguna. Kolom email, password, remember_token, dan
     * email_verified_at dipertahankan karena dipakai langsung oleh sistem auth Laravel.
     */
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            // developer | admin | pimpinan | guru | siswa
            $table->string('peran', 20)->default('siswa')->index();
            $table->string('jabatan')->nullable(); // mis. Kepala Sekolah, Wakasek Kurikulum, Kepala TU
            $table->string('no_whatsapp', 20)->nullable();
            $table->string('foto')->nullable();
            $table->string('tanda_tangan')->nullable(); // path gambar ttd/paraf digital
            $table->boolean('aktif')->default(true);
            $table->timestamp('terakhir_masuk')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('pengguna');
    }
};
