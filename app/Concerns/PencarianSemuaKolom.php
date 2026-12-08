<?php

namespace App\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

trait PencarianSemuaKolom
{
    /**
     * Terapkan pencarian case-insensitive pada daftar kolom dan relasi.
     *
     * @param  Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @param  list<string>  $kolom  Format: 'kolom' atau 'relasi.kolom'
     */
    protected function terapkanPencarian(Builder $query, ?string $cari, array $kolom): Builder
    {
        $kata = trim((string) $cari);
        if ($kata === '') {
            return $query;
        }

        $op = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $pola = '%'.$kata.'%';

        return $query->where(function (Builder $q) use ($kolom, $op, $pola) {
            foreach ($kolom as $item) {
                if (str_contains($item, '.')) {
                    [$relasi, $field] = explode('.', $item, 2);
                    $q->orWhereHas($relasi, fn (Builder $rq) => $rq->where($field, $op, $pola));
                } else {
                    $q->orWhere($item, $op, $pola);
                }
            }
        });
    }
}
