<?php

namespace App\Providers;

use App\Enums\Peran;
use App\Listeners\CatatAktivitasLogin;
use App\Models\AgendaKelas;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        // Akses penuh: Developer, Admin/TU, Pimpinan (Kepsek, Wakasek, Ka. TU)
        Gate::define('kelola-master', fn (User $user): bool => $user->aksesPenuh());

        // Direktori Data Guru & Data Kelas: semua role kecuali Siswa
        Gate::define('lihat-direktori', fn (User $user): bool => $user->peran !== Peran::Siswa);

        // Halaman Aktivitas Login: semua role kecuali Siswa
        Gate::define('lihat-aktivitas-login', fn (User $user): bool => $user->peran !== Peran::Siswa);

        // Pencatat otomatis aktivitas login, keluar, dan gagal masuk untuk seluruh role
        Event::listen(Login::class, [CatatAktivitasLogin::class, 'tanganiMasuk']);
        Event::listen(Logout::class, [CatatAktivitasLogin::class, 'tanganiKeluar']);
        Event::listen(Failed::class, [CatatAktivitasLogin::class, 'tanganiGagal']);

        // Input absensi harian untuk kelas tertentu: akses penuh, wali kelas, atau KM/Sekretaris kelas tsb
        Gate::define('input-absensi', function (User $user, Kelas $kelas): bool {
            if ($user->aksesPenuh()) {
                return true;
            }
            if ($user->guru && $kelas->wali_kelas_id === $user->guru->id) {
                return true;
            }
            if ($user->siswa) {
                return $user->siswa->keanggotaan()
                    ->where('kelas_id', $kelas->id)
                    ->whereIn('jabatan', ['ketua_murid', 'sekretaris'])
                    ->exists();
            }

            return false;
        });

        // Akses halaman input agenda mengajar (guru atau akses penuh)
        Gate::define('input-agenda', fn (User $user): bool => $user->aksesPenuh() || $user->guru !== null);

        // Isi materi pada slot jadwal tertentu: HANYA guru pengampu slot tsb, atau akses penuh
        Gate::define('isi-slot-jadwal', function (User $user, Jadwal $jadwal): bool {
            if ($user->aksesPenuh()) {
                return true;
            }

            return $user->guru !== null && $jadwal->guru_id === $user->guru->id;
        });

        // Edit / hapus materi agenda: HANYA guru pengampu pemilik agenda tsb, atau akses penuh.
        // Wali kelas TIDAK BOLEH mengedit materi guru lain di kelas perwaliannya!
        Gate::define('ubah-agenda', function (User $user, AgendaKelas $agenda): bool {
            if ($user->aksesPenuh()) {
                return true;
            }

            return $user->guru !== null && $agenda->guru_id === $user->guru->id;
        });

        // Mentoring kelas perwalian (lihat pantauan harian, tandai status jam kosong + keterangan, beri catatan):
        // Wali kelas dari kelas tsb ATAU akses penuh (Admin / Pimpinan / Developer)
        Gate::define('mentoring-kelas', function (User $user, Kelas $kelas): bool {
            if ($user->aksesPenuh()) {
                return true;
            }

            return $user->guru !== null && $kelas->wali_kelas_id === $user->guru->id;
        });

        // Rekap & pemeriksaan wali kelas: akses penuh atau wali kelas tsb
        Gate::define('kelola-rekap', function (User $user, Kelas $kelas): bool {
            if ($user->aksesPenuh()) {
                return true;
            }

            return $user->guru !== null && $kelas->wali_kelas_id === $user->guru->id;
        });
    }
}
