<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['absensi_harian_id', 'siswa_id', 'status', 'keterangan'])]
class KetidakhadiranSiswa extends Model
{
    protected $table = 'ketidakhadiran_siswa';

    /** @return BelongsTo<AbsensiHarian, $this> */
    public function absensiHarian(): BelongsTo
    {
        return $this->belongsTo(AbsensiHarian::class);
    }

    /** @return BelongsTo<Siswa, $this> */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }
}
