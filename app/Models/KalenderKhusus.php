<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $semester_id
 * @property Carbon $tanggal_mulai
 * @property Carbon $tanggal_selesai
 * @property string $jenis libur|pekan_ganjil|pekan_genap
 * @property string|null $keterangan
 */
#[Fillable(['semester_id', 'tanggal_mulai', 'tanggal_selesai', 'jenis', 'keterangan'])]
class KalenderKhusus extends Model
{
    protected $table = 'kalender_khusus';

    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'tanggal_selesai' => 'date'];
    }

    /** @return BelongsTo<Semester, $this> */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }
}
