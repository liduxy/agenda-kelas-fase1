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
            $table->boolean('sedang_pkl')->default(false)->after('wali_kelas_id');
        });

        Schema::create('pengaturan_sistem', function (Blueprint $table) {
            $table->string('kunci', 80)->primary();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });

        // Otomatis aktifkan sedang_pkl pada kelas yang jadwalnya berisi mata pelajaran PKL
        $mapelPklIds = DB::table('mata_pelajaran')
            ->whereRaw("UPPER(nama) = 'PKL' OR UPPER(kode) = 'PKL'")
            ->pluck('id')
            ->all();

        if (! empty($mapelPklIds)) {
            $kelasPklIds = DB::table('jadwal')
                ->whereIn('mata_pelajaran_id', $mapelPklIds)
                ->distinct()
                ->pluck('kelas_id')
                ->all();

            if (! empty($kelasPklIds)) {
                DB::table('kelas')->whereIn('id', $kelasPklIds)->update(['sedang_pkl' => true]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan_sistem');

        Schema::table('kelas', function (Blueprint $table) {
            $table->dropColumn('sedang_pkl');
        });
    }
};
