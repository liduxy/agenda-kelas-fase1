<?php

namespace App\Http\Controllers;

use App\Concerns\PencarianSemuaKolom;
use App\Enums\Peran;
use App\Models\AktivitasLogin;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AktivitasLoginController extends Controller
{
    use PencarianSemuaKolom;

    public function index(Request $request): Response
    {
        Gate::authorize('lihat-aktivitas-login');

        $user = $request->user();
        $cari = trim($request->string('cari')->toString());
        $peran = $request->string('peran')->toString();
        $status = $request->string('status')->toString();
        $tanggal = $request->string('tanggal')->toString();
        $hanyaSaya = $request->boolean('hanya_saya');

        $peranValid = collect(Peran::cases())->pluck('value')->all();
        if (! in_array($peran, $peranValid, true)) {
            $peran = '';
        }

        if (! in_array($status, ['berhasil', 'keluar', 'gagal'], true)) {
            $status = '';
        }

        $query = AktivitasLogin::query()
            ->with(['pengguna:id,nama,email,peran,jabatan,terakhir_masuk'])
            ->when($peran !== '', fn ($q) => $q->where('peran', $peran))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($tanggal !== '', fn ($q) => $q->whereDate('waktu_aktivitas', $tanggal))
            ->when($hanyaSaya, fn ($q) => $q->where('pengguna_id', $user->id))
            ->orderByDesc('waktu_aktivitas')
            ->orderByDesc('id');

        $this->terapkanPencarian($query, $cari, [
            'nama_pengguna',
            'email',
            'peran',
            'status',
            'alamat_ip',
            'peramban',
            'pengguna.jabatan',
        ]);

        $daftarAktivitas = $query->paginate(25)->withQueryString()->through(function (AktivitasLogin $item) {
            $enumPeran = $item->peran ? Peran::tryFrom($item->peran) : null;

            return [
                'id' => $item->id,
                'pengguna_id' => $item->pengguna_id,
                'nama_pengguna' => $item->pengguna?->nama ?? $item->nama_pengguna,
                'email' => $item->pengguna?->email ?? $item->email,
                'jabatan' => $item->pengguna?->jabatan,
                'peran' => $item->peran,
                'label_peran' => $enumPeran?->label() ?? ($item->peran ? ucfirst($item->peran) : 'Tidak Diketahui'),
                'status' => $item->status,
                'alamat_ip' => $item->alamat_ip ?? '-',
                'peramban' => $item->peramban ?? AktivitasLogin::ringkasAgenPengguna($item->agen_pengguna),
                'agen_pengguna' => $item->agen_pengguna,
                'waktu_format' => $item->waktu_aktivitas?->translatedFormat('d M Y, H:i:s') ?? '-',
                'waktu_relatif' => $item->waktu_aktivitas?->diffForHumans() ?? '-',
            ];
        });

        // Sesi yang sedang aktif saat ini (berdasarkan tabel sessions Laravel)
        $batasAktif = now()->subMinutes((int) config('session.lifetime', 120))->timestamp;
        $barisSesi = DB::table('sessions')
            ->whereNotNull('user_id')
            ->where('last_activity', '>=', $batasAktif)
            ->orderByDesc('last_activity')
            ->limit(20)
            ->get(['user_id', 'ip_address', 'user_agent', 'last_activity']);

        $penggunaSesi = User::whereIn('id', $barisSesi->pluck('user_id')->unique()->all())
            ->get(['id', 'nama', 'email', 'peran', 'jabatan'])
            ->keyBy('id');

        $sesiAktif = $barisSesi
            ->map(function ($s) use ($penggunaSesi) {
                /** @var User|null $u */
                $u = $penggunaSesi->get($s->user_id);
                if (! $u) {
                    return null;
                }
                $waktu = Carbon::createFromTimestamp((int) $s->last_activity);

                return [
                    'pengguna_id' => $u->id,
                    'nama' => $u->nama,
                    'email' => $u->email,
                    'jabatan' => $u->jabatan,
                    'peran' => $u->peran->value,
                    'label_peran' => $u->peran->label(),
                    'alamat_ip' => $s->ip_address ?? '-',
                    'peramban' => AktivitasLogin::ringkasAgenPengguna($s->user_agent),
                    'terakhir_aktif' => $waktu->diffForHumans(),
                ];
            })
            ->filter()
            ->unique('pengguna_id')
            ->values();

        $hariIni = now()->toDateString();

        $statistik = [
            'sesi_aktif' => DB::table('sessions')
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', $batasAktif)
                ->distinct()
                ->count('user_id'),
            'login_hari_ini' => AktivitasLogin::whereDate('waktu_aktivitas', $hariIni)
                ->where('status', 'berhasil')
                ->count(),
            'pengguna_unik_hari_ini' => AktivitasLogin::whereDate('waktu_aktivitas', $hariIni)
                ->where('status', 'berhasil')
                ->whereNotNull('pengguna_id')
                ->distinct()
                ->count('pengguna_id'),
            'gagal_hari_ini' => AktivitasLogin::whereDate('waktu_aktivitas', $hariIni)
                ->where('status', 'gagal')
                ->count(),
            'per_peran_hari_ini' => AktivitasLogin::whereDate('waktu_aktivitas', $hariIni)
                ->where('status', 'berhasil')
                ->whereNotNull('peran')
                ->selectRaw('peran, COUNT(*) as total')
                ->groupBy('peran')
                ->pluck('total', 'peran'),
        ];

        return Inertia::render('aktivitas-login/index', [
            'daftarAktivitas' => $daftarAktivitas,
            'sesiAktif' => $sesiAktif,
            'statistik' => $statistik,
            'opsiPeran' => Peran::opsi(),
            'filter' => [
                'cari' => $cari,
                'peran' => $peran,
                'status' => $status,
                'tanggal' => $tanggal,
                'hanya_saya' => $hanyaSaya,
            ],
        ]);
    }
}
