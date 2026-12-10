<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'kelompok'])]
class MataPelajaran extends Model
{
    protected $table = 'mata_pelajaran';

    /** @return HasMany<Jadwal, $this> */
    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public function adalahPkl(): bool
    {
        return strtoupper(trim($this->kode)) === 'PKL' || strtoupper(trim($this->nama)) === 'PKL';
    }
}
