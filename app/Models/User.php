<?php

namespace App\Models;

use App\Enums\Peran;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Model akun pengguna (tabel `pengguna`).
 *
 * @property int $id
 * @property string $nama
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property Peran $peran
 * @property string|null $jabatan
 * @property string|null $no_whatsapp
 * @property string|null $foto
 * @property string|null $tanda_tangan
 * @property bool $aktif
 * @property Carbon|null $terakhir_masuk
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Guru|null $guru
 * @property-read Siswa|null $siswa
 */
#[Fillable(['nama', 'email', 'password', 'peran', 'jabatan', 'no_whatsapp', 'foto', 'tanda_tangan', 'aktif'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    /** @var list<string> */
    protected $appends = ['url_tanda_tangan'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terakhir_masuk' => 'datetime',
            'password' => 'hashed',
            'peran' => Peran::class,
            'aktif' => 'boolean',
        ];
    }

    /** @return HasOne<Guru, $this> */
    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'pengguna_id');
    }

    /** @return HasOne<Siswa, $this> */
    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class, 'pengguna_id');
    }

    /** @return HasMany<AktivitasLogin, $this> */
    public function aktivitasLogin(): HasMany
    {
        return $this->hasMany(AktivitasLogin::class, 'pengguna_id');
    }

    /**
     * Notifikasi disimpan di tabel `notifikasi`.
     *
     * @return MorphMany<Notifikasi, $this>
     */
    public function notifications(): MorphMany
    {
        return $this->morphMany(Notifikasi::class, 'notifiable')->latest();
    }

    /** Developer, Admin/TU, dan Pimpinan (Kepsek, Wakasek, Ka. TU) punya akses penuh. */
    public function aksesPenuh(): bool
    {
        return $this->peran->aksesPenuh();
    }

    public function adalahGuru(): bool
    {
        return $this->guru !== null;
    }

    public function routeNotificationForWhatsapp(): ?string
    {
        return $this->no_whatsapp;
    }

    public function getUrlTandaTanganAttribute(): ?string
    {
        return $this->tanda_tangan ? Storage::disk('public')->url($this->tanda_tangan) : null;
    }
}
