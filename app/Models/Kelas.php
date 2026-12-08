<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['tahun_ajaran_id', 'program_keahlian_id', 'konsentrasi_keahlian_id', 'tingkat', 'nama', 'wali_kelas_id'])]
class Kelas extends Model
{
    protected $table = 'kelas';

    /** @return BelongsTo<TahunAjaran, $this> */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    /** @return BelongsTo<ProgramKeahlian, $this> */
    public function programKeahlian(): BelongsTo
    {
        return $this->belongsTo(ProgramKeahlian::class);
    }

    /** @return BelongsTo<KonsentrasiKeahlian, $this> */
    public function konsentrasiKeahlian(): BelongsTo
    {
        return $this->belongsTo(KonsentrasiKeahlian::class);
    }

    /** @return BelongsTo<Guru, $this> */
    public function waliKelas(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'wali_kelas_id');
    }

    /** @return HasMany<AnggotaKelas, $this> */
    public function anggota(): HasMany
    {
        return $this->hasMany(AnggotaKelas::class)->orderBy('nomor_urut')->orderBy('id');
    }

    /** @return HasMany<Jadwal, $this> */
    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    /** @return HasMany<AgendaKelas, $this> */
    public function agendaKelas(): HasMany
    {
        return $this->hasMany(AgendaKelas::class);
    }

    /** @return HasMany<AbsensiHarian, $this> */
    public function absensiHarian(): HasMany
    {
        return $this->hasMany(AbsensiHarian::class);
    }
}
