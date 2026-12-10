<?php

namespace App\Listeners;

use App\Enums\Peran;
use App\Models\AktivitasLogin;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;

class CatatAktivitasLogin
{
    public function tanganiMasuk(Login $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        $sekarang = now();
        $user->forceFill(['terakhir_masuk' => $sekarang])->saveQuietly();

        $ua = request()->userAgent();

        AktivitasLogin::create([
            'pengguna_id' => $user->id,
            'nama_pengguna' => $user->nama,
            'email' => $user->email,
            'peran' => $user->peran instanceof Peran ? $user->peran->value : (string) $user->peran,
            'status' => 'berhasil',
            'alamat_ip' => request()->ip(),
            'peramban' => AktivitasLogin::ringkasAgenPengguna($ua),
            'agen_pengguna' => $ua,
            'waktu_aktivitas' => $sekarang,
        ]);
    }

    public function tanganiKeluar(Logout $event): void
    {
        $user = $event->user;
        if (! $user instanceof User) {
            return;
        }

        $ua = request()->userAgent();

        AktivitasLogin::create([
            'pengguna_id' => $user->id,
            'nama_pengguna' => $user->nama,
            'email' => $user->email,
            'peran' => $user->peran instanceof Peran ? $user->peran->value : (string) $user->peran,
            'status' => 'keluar',
            'alamat_ip' => request()->ip(),
            'peramban' => AktivitasLogin::ringkasAgenPengguna($ua),
            'agen_pengguna' => $ua,
            'waktu_aktivitas' => now(),
        ]);
    }

    public function tanganiGagal(Failed $event): void
    {
        $user = $event->user instanceof User ? $event->user : null;
        $emailInput = isset($event->credentials['email']) ? (string) $event->credentials['email'] : null;
        $ua = request()->userAgent();

        AktivitasLogin::create([
            'pengguna_id' => $user?->id,
            'nama_pengguna' => $user?->nama ?? ($emailInput ?: 'Percobaan Tidak Dikenal'),
            'email' => $user?->email ?? $emailInput,
            'peran' => $user ? ($user->peran instanceof Peran ? $user->peran->value : (string) $user->peran) : null,
            'status' => 'gagal',
            'alamat_ip' => request()->ip(),
            'peramban' => AktivitasLogin::ringkasAgenPengguna($ua),
            'agen_pengguna' => $ua,
            'waktu_aktivitas' => now(),
        ]);
    }
}
