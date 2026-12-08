<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $tahun_ajaran_id
 * @property string $jenis
 * @property Carbon $tanggal_mulai
 * @property Carbon $tanggal_selesai
 * @property Carbon $tanggal_mulai_pekan
 * @property bool $aktif
 * @property-read TahunAjaran $tahunAjaran
 */
#[Fillable(['tahun_ajaran_id', 'jenis', 'tanggal_mulai', 'tanggal_selesai', 'tanggal_mulai_pekan', 'aktif'])]
class Semester extends Model
{
    protected $table = 'semester';

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'tanggal_mulai_pekan' => 'date',
            'aktif' => 'boolean',
        ];
    }

    /** @return BelongsTo<TahunAjaran, $this> */
    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    /** @return HasMany<KalenderKhusus, $this> */
    public function kalenderKhusus(): HasMany
    {
        return $this->hasMany(KalenderKhusus::class);
    }

    /** @return HasMany<Jadwal, $this> */
    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class);
    }

    public static function aktif(): ?self
    {
        return static::query()->where('aktif', true)->first();
    }

    public static function untukTanggal(CarbonInterface $tanggal): ?self
    {
        return static::query()
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->first();
    }

    public function getLabelAttribute(): string
    {
        return 'Semester '.ucfirst($this->jenis).' '.$this->tahunAjaran->nama;
    }
}
