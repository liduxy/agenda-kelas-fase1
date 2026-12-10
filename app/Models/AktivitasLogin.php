<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'pengguna_id',
    'nama_pengguna',
    'email',
    'peran',
    'status',
    'alamat_ip',
    'peramban',
    'agen_pengguna',
    'waktu_aktivitas',
])]
class AktivitasLogin extends Model
{
    protected $table = 'aktivitas_login';

    protected function casts(): array
    {
        return [
            'waktu_aktivitas' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }

    /**
     * Ringkas string User-Agent menjadi format "Peramban • Sistem Operasi" yang mudah dibaca.
     */
    public static function ringkasAgenPengguna(?string $ua): string
    {
        if (! $ua || trim($ua) === '') {
            return 'Perangkat Tidak Dikenal';
        }

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Microsoft Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Mozilla Firefox',
            str_contains($ua, 'Chrome/') && ! str_contains($ua, 'Chromium') => 'Google Chrome',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            str_contains($ua, 'Symfony') || str_contains($ua, 'Pest') => 'Pengujian Sistem',
            default => 'Peramban Web',
        };

        $os = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'OS Lainnya',
        };

        return "{$browser} • {$os}";
    }
}
