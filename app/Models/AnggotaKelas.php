<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kelas_id', 'siswa_id', 'nomor_urut', 'jabatan'])]
class AnggotaKelas extends Model
{
    protected $table = 'anggota_kelas';

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /** @return BelongsTo<Siswa, $this> */
    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class);
    }

    public function bolehInputAbsensi(): bool
    {
        return in_array($this->jabatan, ['ketua_murid', 'sekretaris'], true);
    }
}
