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

        // Default landing: 'harian' (Rekap Semua Kelas bergaya aSc sehingga setiap kelas langsung terlihat jadwalnya!),
        // kecuali bila URL sudah menyertakan kelas_id / guru_id / ruang spesifik
        $modeDefault = $request->filled('guru_id')
            ? 'guru'
            : ($request->filled('ruang')
                ? 'ruang'
                : ($request->filled('kelas_id') ? 'kelas' : 'harian'));

        $mode = in_array($request->string('mode')->toString(), ['harian', 'semua', 'kelas', 'guru', 'ruang'], true)
            ? $request->string('mode')->toString()
            : $modeDefault;

        $hariKe = $request->filled('hari')
            ? max(1, min(5, $request->integer('hari')))
            : ($hariIni->dayOfWeekIso <= 5 ? $hariIni->dayOfWeekIso : 1);

        $programId = $request->filled('program_id') ? $request->integer('program_id') : null;
        $lihatAsli = $request->boolean('lihat_asli');
        $cari = strtolower(trim($request->string('cari')->toString()));

        $daftarProgram = ProgramKeahlian::query()->orderBy('kode')->get(['id', 'kode', 'nama']);

        $kelasModels = Kelas::query()
            ->when($taAktif, fn ($q) => $q->where('tahun_ajaran_id', $taAktif->id))
            ->when($semester, fn ($q) => $q->whereHas('jadwal', fn ($jq) => $jq->where('semester_id', $semester->id)))
            ->when($programId, fn ($q) => $q->where('program_keahlian_id', $programId))
            ->with(['programKeahlian:id,kode,nama', 'waliKelas:id,nama'])
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $daftarKelas = $kelasModels
            ->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'tingkat' => $k->tingkat,
                'program_id' => $k->program_keahlian_id,
                'program_kode' => $k->programKeahlian?->kode,
                'wali_kelas_id' => $k->wali_kelas_id,
                'wali_kelas' => $k->waliKelas?->nama,
                'sedang_pkl' => $k->sedangPklPada($hariIni),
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

        $daftarRuang = $semester
            ? Jadwal::query()
                ->where('semester_id', $semester->id)
                ->whereNotNull('ruang')
                ->where('ruang', '!=', '')
                ->distinct()
                ->orderBy('ruang')
                ->pluck('ruang')
                ->values()
            : collect();

        $kelasId = $request->filled('kelas_id')
            ? $request->integer('kelas_id')
            : ($daftarKelas->first()['id'] ?? null);

        $guruId = $request->filled('guru_id')
            ? $request->integer('guru_id')
            : ($daftarGuru->first()['id'] ?? null);

        $ruangTerpilih = $request->filled('ruang')
            ? $request->string('ruang')->toString()
            : ($daftarRuang->first() ?? null);

        $kelasTerpilihModel = $kelasModels->firstWhere('id', $kelasId);

        $slotJadwal = collect();
        if ($semester) {
            // Mode Per Kelas: jika kelas sedang PKL hari ini dan user tidak meminta lihat jadwal asli,
            // ubah otomatis tampilan Senin-Jumat menjadi blok PKL tanpa menghapus jadwal mapel asli di DB
            if ($mode === 'kelas' && $kelasTerpilihModel && $kelasTerpilihModel->sedangPklPada($hariIni) && ! $lihatAsli) {
                $slotJadwal = collect([1, 2, 3, 4, 5])->map(fn (int $h) => $this->buatSlotPkl($kelasTerpilihModel, $h));
            } else {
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
                } elseif ($mode === 'ruang' && $ruangTerpilih) {
                    $q->where('ruang', $ruangTerpilih);
                } elseif ($mode === 'harian') {
                    $q->where('hari', $hariKe);
                    if ($programId) {
                        $q->whereHas('kelas', fn ($kq) => $kq->where('program_keahlian_id', $programId));
                    }
                } elseif ($mode === 'semua' && $programId) {
                    $q->whereHas('kelas', fn ($kq) => $kq->where('program_keahlian_id', $programId));
                }

                $rawSlots = $q->get();
                $kelasPklIds = $kelasModels->filter(fn (Kelas $k) => $k->sedangPklPada($hariIni))->pluck('id')->all();

                if ($mode === 'harian' && ! $lihatAsli) {
                    $nonPklSlots = $rawSlots
                        ->reject(fn (Jadwal $j) => in_array($j->kelas_id, $kelasPklIds, true))
                        ->map(fn (Jadwal $j) => $this->formatSlot($j, false));

                    $blokPklHarian = $kelasModels
                        ->filter(fn (Kelas $k) => in_array($k->id, $kelasPklIds, true))
                        ->map(fn (Kelas $k) => $this->buatSlotPkl($k, $hariKe));

                    $slotJadwal = $nonPklSlots->concat($blokPklHarian)->values();
                } elseif ($mode === 'semua' && ! $lihatAsli) {
                    $nonPklSlots = $rawSlots
                        ->reject(fn (Jadwal $j) => in_array($j->kelas_id, $kelasPklIds, true))
                        ->map(fn (Jadwal $j) => $this->formatSlot($j, false));

                    $blokPklMingguan = $kelasModels
                        ->filter(fn (Kelas $k) => in_array($k->id, $kelasPklIds, true))
                        ->flatMap(fn (Kelas $k) => collect([1, 2, 3, 4, 5])->map(fn (int $h) => $this->buatSlotPkl($k, $h)));

                    $slotJadwal = $nonPklSlots->concat($blokPklMingguan)->values();
                } else {
                    $slotJadwal = $rawSlots->map(
                        fn (Jadwal $j) => $this->formatSlot($j, $j->kelas?->sedangPklPada($hariIni) ?? false),
                    );
                }
            }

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

        $semuaKelasAktif = Kelas::query()
            ->when($taAktif, fn ($q) => $q->where('tahun_ajaran_id', $taAktif->id))
            ->when($semester, fn ($q) => $q->whereHas('jadwal', fn ($jq) => $jq->where('semester_id', $semester->id)))
            ->get();
        $jumlahKelasPkl = $semuaKelasAktif->filter(fn (Kelas $k) => $k->sedangPklPada($hariIni))->count();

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
                'total_kelas' => $semuaKelasAktif->count(),
                'kelas_pkl' => $jumlahKelasPkl,
                'kelas_pbm_aktif' => $semuaKelasAktif->count() - $jumlahKelasPkl,
                'total_guru' => Guru::count(),
                'total_ruang' => $daftarRuang->count(),
                'total_program' => $daftarProgram->count(),
                'total_slot' => $semester ? Jadwal::where('semester_id', $semester->id)->where('pekan', $pekan)->count() : 0,
            ],
            'daftarProgram' => $daftarProgram,
            'daftarKelas' => $daftarKelas,
            'daftarGuru' => $daftarGuru,
            'daftarRuang' => $daftarRuang,
            'kelasTerpilih' => $kelasTerpilih,
            'guruTerpilih' => $guruTerpilih,
            'ruangTerpilih' => $ruangTerpilih,
            'slotJadwal' => $slotJadwal,
            'jamPelajaran' => $jamPelajaran,
            'filter' => [
                'mode' => $mode,
                'pekan' => $pekan,
                'kelas_id' => $kelasId,
                'guru_id' => $guruId,
                'ruang' => $ruangTerpilih,
                'hari' => $hariKe,
                'program_id' => $programId,
                'lihat_asli' => $lihatAsli,
                'cari' => $request->string('cari')->toString(),
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function buatSlotPkl(Kelas $k, int $hari): array
    {
        return [
            'id' => -($k->id * 10 + $hari),
            'kelas_id' => $k->id,
            'kelas' => $k->nama,
            'program_kode' => $k->programKeahlian?->kode ?? '-',
            'mata_pelajaran' => 'PKL',
            'kode_mapel' => 'PKL',
            'guru_id' => null,
            'guru' => null,
            'hari' => $hari,
            'jam_ke_mulai' => 1,
            'jam_ke_selesai' => $hari === 5 ? 10 : 11,
            'ruang' => 'DUDI / Industri',
            'kelas_sedang_pkl' => true,
        ];
    }

    /** @return array<string, mixed> */
    private function formatSlot(Jadwal $j, bool $sedangPkl): array
    {
        return [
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
            'kelas_sedang_pkl' => $sedangPkl,
        ];
    }
}
