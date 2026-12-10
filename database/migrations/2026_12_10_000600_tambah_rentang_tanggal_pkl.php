<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->date('tanggal_mulai_pkl')->nullable()->after('sedang_pkl');
            $table->date('tanggal_selesai_pkl')->nullable()->after('tanggal_mulai_pkl');
        });

        // Default Kelas XII yang sedang PKL mulai 2026-11-02 (tanggal berlakunya Jadwal V1.7)
        DB::table('kelas')
            ->where('sedang_pkl', true)
            ->whereNull('tanggal_mulai_pkl')
            ->update(['tanggal_mulai_pkl' => '2026-11-02']);

        // Hapus slot jadwal palsu bermata pelajaran 'PKL' dan hapus 'PKL' dari tabel mata_pelajaran
        $mapelPklIds = DB::table('mata_pelajaran')
            ->whereRaw("UPPER(nama) = 'PKL' OR UPPER(kode) = 'PKL'")
            ->pluck('id')
            ->all();

        if (! empty($mapelPklIds)) {
            DB::table('jadwal')->whereIn('mata_pelajaran_id', $mapelPklIds)->delete();
            DB::table('agenda_kelas')->whereIn('mata_pelajaran_id', $mapelPklIds)->delete();
            DB::table('mata_pelajaran')->whereIn('id', $mapelPklIds)->delete();
        }
    }

    public function down(): void
    {
        Schema::table('kelas', function (Blueprint $table) {
            $table->dropColumn(['tanggal_mulai_pkl', 'tanggal_selesai_pkl']);
        });
    }
};
