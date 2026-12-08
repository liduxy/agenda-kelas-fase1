<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_kelas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->foreignId('jadwal_id')->nullable()->constrained('jadwal')->nullOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran');
            $table->foreignId('guru_id')->nullable()->constrained('guru')->nullOnDelete();
            $table->date('tanggal');
            $table->unsignedTinyInteger('jam_ke_mulai');
            $table->unsignedTinyInteger('jam_ke_selesai');
            // terisi | guru_tidak_hadir | tugas_mandiri | kegiatan_sekolah
            $table->string('status', 30)->default('terisi');
            $table->string('program_diklat')->nullable(); // Prog. Diklat / Bahan Ajar
            $table->text('pokok_bahasan')->nullable();
            $table->string('jenis_tugas', 20)->nullable(); // individu | kelompok
            $table->text('tugas')->nullable();
            $table->timestamp('diparaf_pada')->nullable(); // paraf otomatis dari ttd profil guru
            $table->text('catatan')->nullable();
            $table->foreignId('diisi_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->timestamps();
            $table->index(['kelas_id', 'tanggal']);
            $table->index(['guru_id', 'tanggal']);
        });

        Schema::create('absensi_harian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->date('tanggal');
            $table->boolean('libur')->default(false);
            $table->text('catatan')->nullable();
            $table->foreignId('diisi_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->timestamps();
            $table->unique(['kelas_id', 'tanggal']);
        });

        // Hanya siswa yang TIDAK hadir yang dicatat; siswa lain dianggap hadir.
        Schema::create('ketidakhadiran_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('absensi_harian_id')->constrained('absensi_harian')->cascadeOnDelete();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('status', 10); // sakit | izin | alfa
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->unique(['absensi_harian_id', 'siswa_id']);
        });

        // Pemeriksaan bulanan wali kelas & audit triwulan pimpinan/pengawas
        Schema::create('pemeriksaan_rekap', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
            $table->string('jenis', 20); // bulanan | triwulan
            $table->date('periode_mulai');
            $table->date('periode_selesai');
            $table->foreignId('diperiksa_oleh')->nullable()->constrained('pengguna')->nullOnDelete();
            $table->timestamp('diperiksa_pada')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->unique(['kelas_id', 'jenis', 'periode_mulai']);
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('percakapan_chat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->string('judul')->nullable();
            $table->timestamps();
        });

        Schema::create('pesan_chat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('percakapan_chat_id')->constrained('percakapan_chat')->cascadeOnDelete();
            $table->string('pengirim', 10); // pengguna | asisten
            $table->text('isi');
            $table->unsignedInteger('jumlah_token')->default(0);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['pesan_chat', 'percakapan_chat', 'notifikasi', 'pemeriksaan_rekap',
            'ketidakhadiran_siswa', 'absensi_harian', 'agenda_kelas'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
