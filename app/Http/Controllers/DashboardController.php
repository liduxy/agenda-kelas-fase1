<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\AbsensiHarian;
use App\Models\AgendaKelas;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Semester;
use App\Models\Siswa;
use App\Services\KalenderPekanService;
use App\Services\RekapKelasService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly KalenderPekanService $kalender,
        private readonly RekapKelasService $rekap,
    ) {}

    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing(['guru', 'siswa']);

        $hariIni = now();
        $semester = Semester::aktif();
        $statusHariIni = $this->kalender->statusTanggal($hariIni, $semester);
        $hariKe = $hariIni->dayOfWeekIso;
        $namaHari = KalenderPekanService::NAMA_HARI[$hariKe] ?? '-';

        $kelasWali = $user->guru?->kelasWaliAktif();
        $keanggotaanSiswa = $user->siswa?->keanggotaanAktif();

        // Jadwal hari ini sesuai peran
        $jadwalHariIni = collect();
        if ($semester && $statusHariIni['pekan'] !== 'libur') {
            $qJadwal = Jadwal::query()
                ->where('semester_id', $semester->id)
                ->where('hari', $hariKe)
                ->where('pekan', $statusHariIni['pekan'])
                ->with(['kelas', 'mataPelajaran', 'guru'])
                ->orderBy('jam_ke_mulai');

            if ($user->peran === Peran::Guru && $user->guru) {
                $qJadwal->where('guru_id', $user->guru->id);
            } elseif ($user->peran === Peran::Siswa && $keanggotaanSiswa) {
                $qJadwal->where('kelas_id', $keanggotaanSiswa->kelas_id);
            }

            $jadwalHariIni = $qJadwal->limit(25)->get()
                ->reject(fn (Jadwal $j) => $j->kelas?->sedangPklPada($hariIni) ?? false)
                ->take(15)
                ->values()
                ->map(fn (Jadwal $j) => [
                'id' => $j->id,
                'kelas' => $j->kelas?->nama ?? '-',
                'kelas_id' => $j->kelas_id,
                'mata_pelajaran' => $j->mataPelajaran?->nama ?? '-',
                'guru' => $j->guru?->nama ?? '-',
                'jam_ke_mulai' => $j->jam_ke_mulai,
                'jam_ke_selesai' => $j->jam_ke_selesai,
                'sudah_diisi' => AgendaKelas::query()
                    ->where('jadwal_id', $j->id)
                    ->whereDate('tanggal', $hariIni->toDateString())
                    ->exists(),
            ]);
        }

        // Agenda kosong bulan ini untuk kelas wali (atau semua kelas ringkas jika akses penuh)
        $agendaKosongWali = collect();
        if ($kelasWali) {
            $agendaKosongWali = $this->kalender->deteksiAgendaKosong(
                $kelasWali,
                $hariIni->copy()->startOfMonth(),
                $hariIni,
                $semester,
            )->take(10);
        }

        $statistik = [
            'total_kelas' => Kelas::query()->count(),
            'total_guru' => Guru::query()->count(),
            'total_siswa' => Siswa::query()->count(),
            'agenda_bulan_ini' => AgendaKelas::query()
                ->whereBetween('tanggal', [$hariIni->copy()->startOfMonth(), $hariIni->copy()->endOfMonth()])
                ->count(),
            'absensi_hari_ini' => AbsensiHarian::query()
                ->whereDate('tanggal', $hariIni->toDateString())
                ->count(),
        ];

        return Inertia::render('dashboard', [
            'hariIni' => [
                'tanggal' => $hariIni->translatedFormat('l, d F Y'),
                'tanggal_iso' => $hariIni->toDateString(),
                'hari' => $namaHari,
                'pekan' => $statusHariIni['pekan'],
                'keterangan' => $statusHariIni['keterangan'],
            ],
            'statistik' => $statistik,
            'jadwalHariIni' => $jadwalHariIni,
            'pengingat' => $this->rekap->statusPengingat($hariIni),
            'agendaKosongWali' => $agendaKosongWali,
            'kelasWali' => $kelasWali ? ['id' => $kelasWali->id, 'nama' => $kelasWali->nama] : null,
        ]);
    }
}
