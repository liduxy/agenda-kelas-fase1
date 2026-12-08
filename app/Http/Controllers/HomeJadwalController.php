<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\ProgramKeahlian;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Services\KalenderPekanService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeJadwalController extends Controller
{
    public function __construct(private readonly KalenderPekanService $kalender) {}

    public function __invoke(Request $request): Response
    {
        $hariIni = now();
        $semester = Semester::aktif()?->load('tahunAjaran');
        $taAktif = TahunAjaran::aktif();
        $statusHariIni = $this->kalender->statusTanggal($hariIni, $semester);

        $pekanDefault = $statusHariIni['pekan'] === 'ganjil' ? 'ganjil' : 'genap';
        $pekan = in_array($request->string('pekan')->toString(), ['ganjil', 'genap'], true)
            ? $request->string('pekan')->toString()
            : $pekanDefault;

        $mode = in_array($request->string('mode')->toString(), ['kelas', 'guru', 'harian'], true)
            ? $request->string('mode')->toString()
            : 'kelas';

        $hariKe = $request->filled('hari')
            ? max(1, min(5, $request->integer('hari')))
            : ($hariIni->dayOfWeekIso <= 5 ? $hariIni->dayOfWeekIso : 1);

        $programId = $request->filled('program_id') ? $request->integer('program_id') : null;
        $cari = strtolower(trim($request->string('cari')->toString()));

        $daftarProgram = ProgramKeahlian::query()->orderBy('kode')->get(['id', 'kode', 'nama']);

        $daftarKelas = Kelas::query()
            ->when($taAktif, fn ($q) => $q->where('tahun_ajaran_id', $taAktif->id))
            ->when($programId, fn ($q) => $q->where('program_keahlian_id', $programId))
            ->with(['programKeahlian:id,kode,nama', 'waliKelas:id,nama'])
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get()
            ->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'tingkat' => $k->tingkat,
                'program_id' => $k->program_keahlian_id,
                'program_kode' => $k->programKeahlian?->kode,
                'wali_kelas' => $k->waliKelas?->nama,
            ])
            ->values();

        $daftarGuru = Guru::query()
            ->orderBy('nama')
            ->get(['id', 'kode_guru', 'nama'])
            ->map(fn (Guru $g) => [
                'id' => $g->id,
                'kode_guru' => $g->kode_guru,
                'nama' => $g->nama,
            ]);

        $kelasId = $request->filled('kelas_id')
            ? $request->integer('kelas_id')
            : ($daftarKelas->first()['id'] ?? null);

        $guruId = $request->filled('guru_id')
            ? $request->integer('guru_id')
            : ($daftarGuru->first()['id'] ?? null);

        // Query jadwal sesuai mode (kelas / guru / harian semua kelas)
        $slotJadwal = collect();
        if ($semester) {
            $q = Jadwal::query()
                ->where('semester_id', $semester->id)
                ->where('pekan', $pekan)
                ->with(['kelas.programKeahlian', 'mataPelajaran', 'guru'])
                ->orderBy('hari')
                ->orderBy('jam_ke_mulai');

            if ($mode === 'kelas' && $kelasId) {
                $q->where('kelas_id', $kelasId);
            } elseif ($mode === 'guru' && $guruId) {
                $q->where('guru_id', $guruId);
            } elseif ($mode === 'harian') {
                $q->where('hari', $hariKe);
                if ($programId) {
                    $q->whereHas('kelas', fn ($kq) => $kq->where('program_keahlian_id', $programId));
                }
            }

            $slotJadwal = $q->get()->map(fn (Jadwal $j) => [
                'id' => $j->id,
                'kelas_id' => $j->kelas_id,
                'kelas' => $j->kelas?->nama ?? '-',
                'program_kode' => $j->kelas?->programKeahlian?->kode ?? '-',
                'mata_pelajaran' => $j->mataPelajaran?->nama ?? '-',
                'kode_mapel' => $j->mataPelajaran?->kode ?? '-',
                'guru_id' => $j->guru_id,
                'guru' => $j->guru?->nama ?? null,
                'hari' => $j->hari,
                'jam_ke_mulai' => $j->jam_ke_mulai,
                'jam_ke_selesai' => $j->jam_ke_selesai,
                'ruang' => $j->ruang,
            ]);

            if ($cari !== '') {
                $slotJadwal = $slotJadwal->filter(function (array $s) use ($cari) {
                    $gabung = strtolower(implode(' ', [
                        $s['kelas'],
                        $s['program_kode'],
                        $s['mata_pelajaran'],
                        $s['kode_mapel'],
                        $s['guru'] ?? '',
                        $s['ruang'] ?? '',
                    ]));

                    return str_contains($gabung, $cari);
                })->values();
            }
        }

        // Jam pelajaran resmi per hari (Senin..Jumat)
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

        $kelasTerpilih = $daftarKelas->firstWhere('id', $kelasId);
        $guruTerpilih = $daftarGuru->firstWhere('id', $guruId);

        return Inertia::render('welcome', [
            'hariIni' => [
                'tanggal' => $hariIni->translatedFormat('l, d F Y'),
                'hari_ke' => $hariIni->dayOfWeekIso,
                'pekan' => $statusHariIni['pekan'],
                'keterangan' => $statusHariIni['keterangan'],
            ],
            'semester' => $semester ? [
                'label' => $semester->label,
                'tahun_ajaran' => $semester->tahunAjaran->nama,
                'jenis' => $semester->jenis,
            ] : null,
            'statistik' => [
                'total_kelas' => Kelas::when($taAktif, fn ($q) => $q->where('tahun_ajaran_id', $taAktif->id))->count(),
                'total_guru' => Guru::count(),
                'total_program' => $daftarProgram->count(),
                'total_slot' => $semester ? Jadwal::where('semester_id', $semester->id)->where('pekan', $pekan)->count() : 0,
            ],
            'daftarProgram' => $daftarProgram,
            'daftarKelas' => $daftarKelas,
            'daftarGuru' => $daftarGuru,
            'kelasTerpilih' => $kelasTerpilih,
            'guruTerpilih' => $guruTerpilih,
            'slotJadwal' => $slotJadwal,
            'jamPelajaran' => $jamPelajaran,
            'filter' => [
                'mode' => $mode,
                'pekan' => $pekan,
                'kelas_id' => $kelasId,
                'guru_id' => $guruId,
                'hari' => $hariKe,
                'program_id' => $programId,
                'cari' => $request->string('cari')->toString(),
            ],
        ]);
    }
}
