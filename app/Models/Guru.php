<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['pengguna_id', 'kode_guru', 'nip', 'nama', 'jenis_kelamin', 'status_kepegawaian', 'no_hp'])]
class Guru extends Model
{
    protected $table = 'guru';

    /** @return BelongsTo<User, $this> */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    /** @return HasMany<Kelas, $this> */
    public function kelasWali(): HasMany
    {
        return $this->hasMany(Kelas::class, 'wali_kelas_id');
    }

    /** Kelas yang diwali pada tahun ajaran aktif (boleh null jika tidak menjadi wali). */
    public function kelasWaliAktif(): ?Kelas
    {
        $ta = TahunAjaran::aktif();
        if (! $ta) {
            return null;
        }

        return $this->kelasWali()->where('tahun_ajaran_id', $ta->id)->first();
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
}
