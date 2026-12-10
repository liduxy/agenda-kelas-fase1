<?php

namespace App\Http\Controllers;

use App\Concerns\PencarianSemuaKolom;
use App\Enums\Peran;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JamPelajaran;
use App\Models\Semester;
use App\Services\KalenderPekanService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JadwalGuruController extends Controller
{
    use PencarianSemuaKolom;

    public function __construct(private readonly KalenderPekanService $kalender) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing('guru');
        $hariIni = now();

        $semester = Semester::aktif();
        $pekanSekarang = $this->kalender->statusTanggal($hariIni, $semester)['pekan'];
        $pekan = in_array($request->string('pekan')->toString(), ['ganjil', 'genap'], true)
            ? $request->string('pekan')->toString()
            : ($pekanSekarang === 'genap' ? 'genap' : 'ganjil');

        $daftarGuru = Guru::query()->orderBy('nama')->get(['id', 'kode_guru', 'nama', 'nip']);

        $hanyaDiriSendiri = $user->peran === Peran::Guru && $user->guru !== null;
        $guruId = $hanyaDiriSendiri
            ? $user->guru->id
            : ($request->filled('guru_id')
                ? ($request->string('guru_id')->toString() !== '' ? $request->integer('guru_id') : null)
                : $daftarGuru->first()?->id);

        $cari = $request->string('cari')->toString();

        $query = Jadwal::query()
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->when($guruId, fn ($q) => $q->where('guru_id', $guruId))
            ->where('pekan', $pekan)
            ->with(['kelas', 'mataPelajaran', 'guru'])
            ->orderBy('hari')
            ->orderBy('jam_ke_mulai');

        $this->terapkanPencarian($query, $cari, [
            'pekan',
            'ruang',
            'kelas.nama',
            'mataPelajaran.nama',
            'mataPelajaran.kode',
            'guru.nama',
        ]);

        $jadwal = $query->get()->map(fn (Jadwal $j) => [
            'id' => $j->id,
            'kelas_id' => $j->kelas_id,
            'kelas' => $j->kelas?->nama ?? '-',
            'kelas_sedang_pkl' => $j->kelas?->sedangPklPada($hariIni) ?? false,
            'mata_pelajaran' => $j->mataPelajaran?->nama ?? '-',
            'kode_mapel' => $j->mataPelajaran?->kode ?? '-',
            'guru_id' => $j->guru_id,
            'guru' => $j->guru?->nama ?? '-',
            'hari' => $j->hari,
            'nama_hari' => KalenderPekanService::NAMA_HARI[$j->hari] ?? '-',
            'pekan' => $j->pekan,
            'jam_ke_mulai' => $j->jam_ke_mulai,
            'jam_ke_selesai' => $j->jam_ke_selesai,
            'ruang' => $j->ruang,
            'jumlah_jam' => $j->jumlah_jam,
        ]);

        $jamPelajaran = JamPelajaran::query()
            ->orderBy('hari')
            ->orderBy('jam_ke')
            ->get()
            ->groupBy('hari')
            ->map(fn ($items) => $items->map(fn (JamPelajaran $jp) => [
                'jam_ke' => $jp->jam_ke,
                'waktu_mulai' => substr((string) $jp->waktu_mulai, 0, 5),
                'waktu_selesai' => substr((string) $jp->waktu_selesai, 0, 5),
                'keterangan' => $jp->keterangan,
            ])->values());

        return Inertia::render('jadwal/guru', [
            'jadwal' => $jadwal,
            'daftarGuru' => $hanyaDiriSendiri
                ? $daftarGuru->where('id', $guruId)->values()
                : $daftarGuru,
            'hanyaDiriSendiri' => $hanyaDiriSendiri,
            'hariIniKe' => $hariIni->dayOfWeekIso,
            'jamPelajaran' => $jamPelajaran,
            'filter' => [
                'guru_id' => $guruId,
                'pekan' => $pekan,
                'cari' => $cari,
                'pekan_hari_ini' => $pekanSekarang,
            ],
        ]);
    }
}
