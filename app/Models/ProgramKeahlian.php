<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama'])]
class ProgramKeahlian extends Model
{
    protected $table = 'program_keahlian';

    /** @return HasMany<KonsentrasiKeahlian, $this> */
    public function konsentrasi(): HasMany
    {
        return $this->hasMany(KonsentrasiKeahlian::class);
    }

    /** @return HasMany<Kelas, $this> */
    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }
}
