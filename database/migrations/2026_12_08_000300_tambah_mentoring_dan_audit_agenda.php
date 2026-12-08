<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agenda_kelas', function (Blueprint $table) {
            $table->text('catatan_wali_kelas')->nullable()->after('catatan');
            $table->foreignId('catatan_oleh')->nullable()->after('catatan_wali_kelas')->constrained('pengguna')->nullOnDelete();
            $table->timestamp('catatan_pada')->nullable()->after('catatan_oleh');
            $table->foreignId('diubah_oleh')->nullable()->after('diisi_oleh')->constrained('pengguna')->nullOnDelete();
            $table->timestamp('diubah_pada')->nullable()->after('diubah_oleh');
            $table->json('riwayat_perubahan')->nullable()->after('diubah_pada');
        });
    }

    public function down(): void
    {
        Schema::table('agenda_kelas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('catatan_oleh');
            $table->dropConstrainedForeignId('diubah_oleh');
            $table->dropColumn(['catatan_wali_kelas', 'catatan_pada', 'diubah_pada', 'riwayat_perubahan']);
        });
    }
};
