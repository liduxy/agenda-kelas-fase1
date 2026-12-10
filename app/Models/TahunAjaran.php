<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $nama
 * @property bool $aktif
 */
#[Fillable(['nama', 'aktif'])]
class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    /** @return HasMany<Semester, $this> */
    public function semester(): HasMany
    {
        return $this->hasMany(Semester::class);
    }

    /** @return HasMany<Kelas, $this> */
    public function kelas(): HasMany
    {
        return $this->hasMany(Kelas::class);
    }

    public static function aktif(): ?self
    {
        return static::query()->where('aktif', true)->first();
    }

    /** @param Builder<self> $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }
}
