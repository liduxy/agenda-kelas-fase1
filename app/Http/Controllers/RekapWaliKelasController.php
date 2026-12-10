<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\Kelas;
use App\Models\PemeriksaanRekap;
use App\Models\User;
use App\Services\RekapKelasService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RekapWaliKelasController extends Controller
{
    public function __construct(private readonly RekapKelasService $rekap) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing(['guru', 'siswa']);

        $daftarKelas = Kelas::query()->orderBy('nama')->get(['id', 'nama', 'tingkat', 'wali_kelas_id', 'sedang_pkl', 'tanggal_mulai_pkl', 'tanggal_selesai_pkl']);
        $kelasWaliId = $user->guru?->kelasWaliAktif()?->id;
        $kelasSiswaId = $user->siswa?->keanggotaanAktif()?->kelas_id;

        if ($user->peran === Peran::Guru) {
            abort_if(
                $kelasWaliId === null,
                403,
                'Halaman Rekap Wali Kelas hanya dapat diakses oleh Wali Kelas atau Pimpinan/Admin.',
            );
            $kelas = $daftarKelas->firstWhere('id', $kelasWaliId);
            $daftarKelas = $daftarKelas->where('id', $kelasWaliId)->values();
        } elseif ($user->peran === Peran::Siswa && $kelasSiswaId) {
            $kelas = $daftarKelas->firstWhere('id', $kelasSiswaId);
            $daftarKelas = $daftarKelas->where('id', $kelasSiswaId)->values();
        } else {
            $kelasId = $request->filled('kelas_id') ? $request->integer('kelas_id') : ($kelasWaliId ?? $daftarKelas->first()?->id);
            $kelas = $daftarKelas->firstWhere('id', $kelasId);
        }

        $rentang = $request->string('rentang')->toString() === 'triwulan' ? 'triwulan' : 'bulanan';
        $bulan = $request->integer('bulan') ?: now()->month;
        $tahun = $request->integer('tahun') ?: now()->year;
        $analisis = $request->string('analisis')->toString() ?: 'ringkasan';
        $cari = strtolower(trim($request->string('cari')->toString()));

        [$mulai, $selesai] = $this->hitungPeriode($rentang, $bulan, $tahun);

        $dataRekap = null;
        $bolehPeriksa = false;

        if ($kelas) {
            if ($kelas->sedangPklPeriode($mulai, $selesai)) {
                $kelas->loadMissing('waliKelas');
                $dataRekap = [
                    'kelas' => [
                        'id' => $kelas->id,
                        'nama' => $kelas->nama,
                        'sedang_pkl' => true,
                        'wali_kelas' => $kelas->waliKelas?->nama,
                        'nip_wali' => $kelas->waliKelas?->nip,
                        'ttd_wali_url' => null,
                    ],
                    'periode' => [
                        'mulai' => $mulai->toDateString(),
                        'selesai' => $selesai->toDateString(),
                        'label' => $mulai->translatedFormat('F Y'),
                    ],
                    'ringkasan' => [
                        'jumlah_siswa' => 0,
                        'total_sakit' => 0,
                        'total_izin' => 0,
                        'total_alfa' => 0,
                        'total_agenda_terisi' => 0,
                        'total_jam_terisi' => 0,
                        'total_agenda_kosong' => 0,
                        'hari_absensi_tercatat' => 0,
                    ],
                    'rekap_siswa' => [],
                    'analisis_mapel' => [],
                    'agenda_kosong' => [],
                    'pemeriksaan' => [],
                ];
            } else {
                $bolehPeriksa = Gate::allows('kelola-rekap', $kelas);
                $raw = $this->rekap->buatRekap($kelas, $mulai, $selesai);

                $rekapSiswa = $raw['rekap_siswa'];
                $analisisMapel = $raw['analisis_mapel'];
                $agendaKosong = $raw['agenda_kosong'];

                if ($cari !== '') {
                    $rekapSiswa = $rekapSiswa->filter(fn ($s) => str_contains(strtolower($s['nama'].' '.$s['nis']), $cari))->values();
                    $analisisMapel = $analisisMapel->filter(fn ($m) => str_contains(strtolower($m['mata_pelajaran']), $cari))->values();
                    $agendaKosong = $agendaKosong->filter(fn ($k) => str_contains(strtolower($k['mata_pelajaran'].' '.$k['guru'].' '.$k['tanggal'].' '.$k['hari']), $cari))->values();
                }

                $dataRekap = [
                    'kelas' => [
                        'id' => $kelas->id,
                        'nama' => $kelas->nama,
                        'sedang_pkl' => false,
                        'wali_kelas' => $raw['kelas']->waliKelas?->nama,
                        'nip_wali' => $raw['kelas']->waliKelas?->nip,
                        'ttd_wali_url' => $raw['kelas']->waliKelas?->pengguna?->url_tanda_tangan,
                    ],
                    'periode' => $raw['periode'],
                    'ringkasan' => $raw['ringkasan'],
                    'rekap_siswa' => $rekapSiswa,
                    'analisis_mapel' => $analisisMapel,
                    'agenda_kosong' => $agendaKosong,
                    'pemeriksaan' => $raw['pemeriksaan']->map(fn (PemeriksaanRekap $p) => [
                        'jenis' => $p->jenis,
                        'pemeriksa' => $p->pemeriksa?->nama,
                        'diperiksa_pada' => $p->diperiksa_pada?->translatedFormat('d M Y H:i'),
                        'catatan' => $p->catatan,
                    ]),
                ];
            }
        }

        return Inertia::render('rekap/index', [
            'daftarKelas' => $daftarKelas->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'sedang_pkl' => $k->sedangPklPeriode($mulai, $selesai),
            ])->values(),
            'rekap' => $dataRekap,
            'pengingat' => $this->rekap->statusPengingat(),
            'bolehPeriksa' => $bolehPeriksa,
            'filter' => [
                'kelas_id' => $kelas?->id,
                'rentang' => $rentang,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'analisis' => $analisis,
                'cari' => $request->string('cari')->toString(),
            ],
        ]);
    }

    public function tandaiDiperiksa(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jenis' => ['required', 'in:bulanan,triwulan'],
            'periode_mulai' => ['required', 'date'],
            'periode_selesai' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $kelas = Kelas::findOrFail($data['kelas_id']);
        Gate::authorize('kelola-rekap', $kelas);

        PemeriksaanRekap::updateOrCreate(
            [
                'kelas_id' => $kelas->id,
                'jenis' => $data['jenis'],
                'periode_mulai' => $data['periode_mulai'],
            ],
            [
                'periode_selesai' => $data['periode_selesai'],
                'diperiksa_oleh' => $request->user()->id,
                'diperiksa_pada' => now(),
                'catatan' => $data['catatan'] ?? null,
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rekap berhasil ditandai telah diperiksa.']);

        return back();
    }

    /** Cetak PDF Buku Administrasi Kelas (1 bulan atau 3 bulan). */
    public function cetakPdf(Request $request): HttpResponse
    {
        $kelas = Kelas::findOrFail($request->integer('kelas_id'));
        Gate::authorize('kelola-rekap', $kelas);
        $rentang = $request->string('rentang')->toString() === 'triwulan' ? 'triwulan' : 'bulanan';
        $bulan = $request->integer('bulan') ?: now()->month;
        $tahun = $request->integer('tahun') ?: now()->year;
        [$mulai, $selesai] = $this->hitungPeriode($rentang, $bulan, $tahun);
        abort_if($kelas->sedangPklPeriode($mulai, $selesai), 422, 'Kelas sedang PKL pada periode ini — laporan dan absensi dikelola di Aplikasi PKL.');

        $data = $this->rekap->buatRekap($kelas, $mulai, $selesai);
        $kepsek = User::where('peran', Peran::Pimpinan->value)->where('jabatan', 'ilike', '%Kepala Sekolah%')->first();

        $waliTtdPath = $data['kelas']->waliKelas?->pengguna?->tanda_tangan
            ? storage_path('app/public/'.$data['kelas']->waliKelas->pengguna->tanda_tangan)
            : null;
        $kepsekTtdPath = $kepsek?->tanda_tangan
            ? storage_path('app/public/'.$kepsek->tanda_tangan)
            : null;

        $pdf = Pdf::loadView('pdf.rekap-buku-agenda', [
            'rekap' => $data,
            'rentang' => $rentang,
            'bulan' => $bulan,
            'tahun' => $tahun,
            'kepsekNama' => $kepsek?->nama ?? 'Dede Fajriadi, S.Pd., M.Pd.',
            'kepsekNip' => '19840222 200901 1 005',
            'waliTtdPath' => ($waliTtdPath && is_file($waliTtdPath)) ? $waliTtdPath : null,
            'kepsekTtdPath' => ($kepsekTtdPath && is_file($kepsekTtdPath)) ? $kepsekTtdPath : null,
        ])->setPaper('a4', 'landscape');

        $namaBerkas = 'Buku_Agenda_'.$kelas->nama.'_'.$rentang.'_'.$tahun.'_'.$bulan.'.pdf';

        return $pdf->stream($namaBerkas);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function hitungPeriode(string $rentang, int $bulan, int $tahun): array
    {
        if ($rentang === 'triwulan') {
            $awalTriwulan = (int) (floor(($bulan - 1) / 3) * 3) + 1;
            $mulai = Carbon::create($tahun, $awalTriwulan, 1)->startOfDay();
            $selesai = $mulai->copy()->addMonths(2)->endOfMonth();

            return [$mulai, $selesai];
        }

        $mulai = Carbon::create($tahun, $bulan, 1)->startOfDay();

        return [$mulai, $mulai->copy()->endOfMonth()];
    }
}
