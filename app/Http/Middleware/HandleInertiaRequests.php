<?php

namespace App\Http\Middleware;

use App\Models\Semester;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $authUser = null;

        if ($user) {
            $user->loadMissing(['guru', 'siswa']);
            $kelasWali = $user->guru?->kelasWaliAktif();
            $keanggotaan = $user->siswa?->keanggotaanAktif();

            $authUser = [
                'id' => $user->id,
                'nama' => $user->nama,
                'name' => $user->nama, // kompatibilitas komponen starter kit
                'email' => $user->email,
                'peran' => $user->peran->value,
                'peran_label' => $user->peran->label(),
                'jabatan' => $user->jabatan,
                'no_whatsapp' => $user->no_whatsapp,
                'url_tanda_tangan' => $user->url_tanda_tangan,
                'akses_penuh' => $user->aksesPenuh(),
                'guru_id' => $user->guru?->id,
                'kelas_wali' => $kelasWali ? ['id' => $kelasWali->id, 'nama' => $kelasWali->nama] : null,
                'siswa_id' => $user->siswa?->id,
                'kelas_siswa' => $keanggotaan ? [
                    'id' => $keanggotaan->kelas->id,
                    'nama' => $keanggotaan->kelas->nama,
                    'jabatan' => $keanggotaan->jabatan,
                ] : null,
                'boleh_input_absensi' => $user->aksesPenuh()
                    || $kelasWali !== null
                    || ($keanggotaan?->bolehInputAbsensi() ?? false),
                'notifikasi_belum_dibaca' => $user->unreadNotifications()->count(),
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ];
        }

        $semesterAktif = Semester::aktif()?->load('tahunAjaran');

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $authUser,
            ],
            'semesterAktif' => $semesterAktif ? [
                'id' => $semesterAktif->id,
                'jenis' => $semesterAktif->jenis,
                'tahun_ajaran' => $semesterAktif->tahunAjaran->nama,
                'label' => $semesterAktif->label,
            ] : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
