<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kelas_id', 'tanggal', 'libur', 'catatan', 'diisi_oleh'])]
class AbsensiHarian extends Model
{
    protected $table = 'absensi_harian';

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'libur' => 'boolean',
        ];
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /** @return BelongsTo<User, $this> */
    public function pengisi(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diisi_oleh');
    }

    /** @return HasMany<KetidakhadiranSiswa, $this> */
    public function ketidakhadiran(): HasMany
    {
        return $this->hasMany(KetidakhadiranSiswa::class);
    }
}
