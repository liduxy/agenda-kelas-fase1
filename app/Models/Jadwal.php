<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['semester_id', 'kelas_id', 'mata_pelajaran_id', 'guru_id', 'hari', 'pekan', 'jam_ke_mulai', 'jam_ke_selesai', 'ruang'])]
class Jadwal extends Model
{
    protected $table = 'jadwal';

    /** @return BelongsTo<Semester, $this> */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /** @return BelongsTo<Kelas, $this> */
    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    /** @return BelongsTo<MataPelajaran, $this> */
    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class);
    }

    /** @return BelongsTo<Guru, $this> */
    public function guru(): BelongsTo
    {
        return $this->belongsTo(Guru::class);
    }

    /** @return HasMany<AgendaKelas, $this> */
    public function agendaKelas(): HasMany
    {
        return $this->hasMany(AgendaKelas::class);
    }

    public function getJumlahJamAttribute(): int
    {
        return max(1, ($this->jam_ke_selesai - $this->jam_ke_mulai) + 1);
    }
}
