<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['pengguna_id', 'nis', 'nisn', 'nama', 'jenis_kelamin'])]
class Siswa extends Model
{
    protected $table = 'siswa';

    /** @return BelongsTo<User, $this> */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    /** @return HasMany<AnggotaKelas, $this> */
    public function keanggotaan(): HasMany
    {
        return $this->hasMany(AnggotaKelas::class);
    }

    /** Keanggotaan pada tahun ajaran aktif. */
    public function keanggotaanAktif(): ?AnggotaKelas
    {
        $ta = TahunAjaran::aktif();
        if (! $ta) {
            return null;
        }

        return $this->keanggotaan()
            ->whereHas('kelas', fn ($q) => $q->where('tahun_ajaran_id', $ta->id))
            ->with('kelas')
            ->first();
    }

    /** @return HasMany<KetidakhadiranSiswa, $this> */
    public function ketidakhadiran(): HasMany
    {
        return $this->hasMany(KetidakhadiranSiswa::class);
    }
}
