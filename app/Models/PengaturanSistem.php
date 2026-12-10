<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kunci', 'nilai'])]
class PengaturanSistem extends Model
{
    protected $table = 'pengaturan_sistem';

    protected $primaryKey = 'kunci';

    public $incrementing = false;

    protected $keyType = 'string';

    public static function ambil(string $kunci, ?string $default = null): ?string
    {
        $row = static::query()->find($kunci);

        return $row?->nilai ?? $default;
    }

    public static function simpan(string $kunci, ?string $nilai): void
    {
        static::query()->updateOrCreate(
            ['kunci' => $kunci],
            ['nilai' => $nilai !== null && trim($nilai) !== '' ? trim($nilai) : null],
        );
    }

    public static function urlAplikasiPkl(): ?string
    {
        return static::ambil('url_aplikasi_pkl') ?: (config('services.aplikasi_pkl.url') ?: null);
    }
}
