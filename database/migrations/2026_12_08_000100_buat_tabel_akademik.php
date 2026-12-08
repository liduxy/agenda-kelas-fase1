<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahun_ajaran', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 20)->unique(); // 2026/2027
            $table->boolean('aktif')->default(false);
            $table->timestamps();
        });

        Schema::create('semester', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->string('jenis', 10); // ganjil | genap
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            // Senin minggu pertama yang dihitung sebagai PEKAN GANJIL
            $table->date('tanggal_mulai_pekan');
            $table->boolean('aktif')->default(false);
            $table->timestamps();
            $table->unique(['tahun_ajaran_id', 'jenis']);
        });

        // Hari libur atau pengecualian pekan (override ganjil/genap)
        Schema::create('kalender_khusus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semester')->cascadeOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('jenis', 20); // libur | pekan_ganjil | pekan_genap
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('program_keahlian', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('konsentrasi_keahlian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_keahlian_id')->constrained('program_keahlian')->cascadeOnDelete();
            $table->string('kode', 10)->unique();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('guru', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->unique()->constrained('pengguna')->nullOnDelete();
            $table->string('kode_guru', 10)->nullable()->unique(); // kode pada jadwal
            $table->string('nip', 30)->nullable()->unique();
            $table->string('nama');
            $table->string('jenis_kelamin', 1)->nullable(); // L | P
            $table->string('status_kepegawaian', 30)->nullable(); // PNS, PPPK, Honorer
            $table->string('no_hp', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->unique()->constrained('pengguna')->nullOnDelete();
            $table->string('nis', 30)->unique(); // nomor induk
            $table->string('nisn', 20)->nullable()->unique();
            $table->string('nama');
            $table->string('jenis_kelamin', 1)->nullable();
            $table->timestamps();
        });

        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->foreignId('program_keahlian_id')->constrained('program_keahlian');
            $table->foreignId('konsentrasi_keahlian_id')->nullable()->constrained('konsentrasi_keahlian')->nullOnDelete();
            $table->string('tingkat', 3); // X | XI | XII
            $table->string('nama', 30); // XII GIM, X RPL 1
            $table->foreignId('wali_kelas_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tahun_ajaran_id', 'nama']);
            $table->unique(['tahun_ajaran_id', 'wali_kelas_id']);
        });

        Schema::create('anggota_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor_urut')->nullable();
            // anggota | ketua_murid | sekretaris (2 terakhir boleh input absensi)
            $table->string('jabatan', 20)->default('anggota');
            $table->timestamps();
            $table->unique(['kelas_id', 'siswa_id']);
        });

        Schema::create('mata_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama');
            $table->string('kelompok', 50)->nullable(); // Umum, Kejuruan, Muatan Lokal
            $table->timestamps();
        });

        // Waktu tiap jam pelajaran; hari 1=Senin ... 6=Sabtu
        Schema::create('jam_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('hari');
            $table->unsignedTinyInteger('jam_ke');
            $table->time('waktu_mulai');
            $table->time('waktu_selesai');
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['hari', 'jam_ke']);
        });

        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('semester_id')->constrained('semester')->cascadeOnDelete();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran');
            $table->foreignId('guru_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->unsignedTinyInteger('hari');
            $table->string('pekan', 10); // ganjil | genap
            $table->unsignedTinyInteger('jam_ke_mulai');
            $table->unsignedTinyInteger('jam_ke_selesai');
            $table->timestamps();
            $table->index(['semester_id', 'kelas_id', 'hari', 'pekan']);
            $table->index(['semester_id', 'guru_id', 'hari', 'pekan']);
        });
    }

    public function down(): void
    {
        foreach (['jadwal', 'jam_pelajaran', 'mata_pelajaran', 'anggota_kelas', 'kelas', 'siswa', 'guru',
            'konsentrasi_keahlian', 'program_keahlian', 'kalender_khusus', 'semester', 'tahun_ajaran'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
