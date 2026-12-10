<?php

namespace App\Http\Controllers;

use App\Concerns\PencarianSemuaKolom;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Services\KalenderPekanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class JadwalKelasController extends Controller
{
    use PencarianSemuaKolom;

    public function __construct(private readonly KalenderPekanService $kalender) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing(['guru', 'siswa']);
        $hariIni = now();

        $semester = Semester::aktif();
        $taAktif = TahunAjaran::aktif();
        $pekanSekarang = $this->kalender->statusTanggal($hariIni, $semester)['pekan'];
        $pekan = in_array($request->string('pekan')->toString(), ['ganjil', 'genap'], true)
            ? $request->string('pekan')->toString()
            : ($pekanSekarang === 'genap' ? 'genap' : 'ganjil');

        $daftarKelas = Kelas::query()
            ->when($taAktif, fn ($q) => $q->where('tahun_ajaran_id', $taAktif->id))
            ->with(['programKeahlian', 'konsentrasiKeahlian', 'waliKelas'])
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $defaultKelasId = $user->siswa?->keanggotaanAktif()?->kelas_id
            ?? $user->guru?->kelasWaliAktif()?->id
            ?? $daftarKelas->first()?->id;

        $kelasId = $request->filled('kelas_id')
            ? ($request->string('kelas_id')->toString() !== '' ? $request->integer('kelas_id') : null)
            : $defaultKelasId;

        $lihatAsli = $request->boolean('lihat_asli');
        $cari = $request->string('cari')->toString();
        $kelasTerpilih = $kelasId ? $daftarKelas->firstWhere('id', $kelasId) : null;
        $kelasSedangPkl = $kelasTerpilih?->sedangPklPada($hariIni) ?? false;

        if ($kelasTerpilih && $kelasSedangPkl && ! $lihatAsli) {
            // Otomatis berubah menjadi blok PKL Senin-Jumat tanpa mengubah jadwal mapel asli di DB
            $jadwal = collect([1, 2, 3, 4, 5])->map(fn (int $h) => [
                'id' => -$h,
                'kelas_id' => $kelasTerpilih->id,
                'kelas' => $kelasTerpilih->nama,
                'mata_pelajaran_id' => 0,
                'mata_pelajaran' => 'PKL',
                'kode_mapel' => 'PKL',
                'guru_id' => null,
                'guru' => 'Dikelola di Aplikasi PKL',
                'kode_guru' => null,
                'hari' => $h,
                'nama_hari' => KalenderPekanService::NAMA_HARI[$h] ?? '-',
                'pekan' => $pekan,
                'jam_ke_mulai' => 1,
                'jam_ke_selesai' => $h === 5 ? 10 : 11,
                'ruang' => 'DUDI / Industri',
                'adalah_blok_pkl' => true,
            ]);
        } else {
            $query = Jadwal::query()
                ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
                ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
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
                'guru.kode_guru',
            ]);

            $jadwal = $query->get()->map(fn (Jadwal $j) => [
                'id' => $j->id,
                'kelas_id' => $j->kelas_id,
                'kelas' => $j->kelas?->nama ?? '-',
                'mata_pelajaran_id' => $j->mata_pelajaran_id,
                'mata_pelajaran' => ($j->kelas && ! $lihatAsli && $j->kelas->sedangPklPada($hariIni))
                    ? 'PKL'
                    : ($j->mataPelajaran?->nama ?? '-'),
                'kode_mapel' => ($j->kelas && ! $lihatAsli && $j->kelas->sedangPklPada($hariIni))
                    ? 'PKL'
                    : ($j->mataPelajaran?->kode ?? '-'),
                'guru_id' => $j->guru_id,
                'guru' => ($j->kelas && ! $lihatAsli && $j->kelas->sedangPklPada($hariIni))
                    ? 'Dikelola di Aplikasi PKL'
                    : ($j->guru?->nama ?? '-'),
                'kode_guru' => $j->guru?->kode_guru,
                'hari' => $j->hari,
                'nama_hari' => KalenderPekanService::NAMA_HARI[$j->hari] ?? '-',
                'pekan' => $j->pekan,
                'jam_ke_mulai' => $j->jam_ke_mulai,
                'jam_ke_selesai' => $j->jam_ke_selesai,
                'ruang' => ($j->kelas && ! $lihatAsli && $j->kelas->sedangPklPada($hariIni))
                    ? 'DUDI / Industri'
                    : $j->ruang,
                'adalah_blok_pkl' => $j->kelas ? (! $lihatAsli && $j->kelas->sedangPklPada($hariIni)) : false,
            ]);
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

        return Inertia::render('jadwal/kelas', [
            'jadwal' => $jadwal,
            'daftarKelas' => $daftarKelas->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'tingkat' => $k->tingkat,
                'program' => $k->programKeahlian?->kode,
                'wali_kelas_id' => $k->wali_kelas_id,
                'wali_kelas' => $k->waliKelas?->nama,
                'sedang_pkl' => $k->sedangPklPada($hariIni),
            ]),
            'kelasSedangPkl' => $kelasSedangPkl,
            'hariIniKe' => $hariIni->dayOfWeekIso,
            'jamPelajaran' => $jamPelajaran,
            'daftarMapel' => $user->aksesPenuh() ? MataPelajaran::query()->orderBy('nama')->get(['id', 'kode', 'nama']) : [],
            'daftarGuru' => $user->aksesPenuh() ? Guru::query()->orderBy('nama')->get(['id', 'kode_guru', 'nama']) : [],
            'filter' => [
                'kelas_id' => $kelasId,
                'pekan' => $pekan,
                'cari' => $cari,
                'lihat_asli' => $lihatAsli,
                'pekan_hari_ini' => $pekanSekarang,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-master');
        $semester = Semester::aktif();
        abort_unless($semester !== null, 422, 'Belum ada semester aktif.');

        $data = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
            'guru_id' => ['nullable', 'exists:guru,id'],
            'hari' => ['required', 'integer', 'between:1,6'],
            'pekan' => ['required', 'in:ganjil,genap'],
            'jam_ke_mulai' => ['required', 'integer', 'between:1,12'],
            'jam_ke_selesai' => ['required', 'integer', 'gte:jam_ke_mulai', 'lte:12'],
            'ruang' => ['nullable', 'string', 'max:80'],
        ]);

        Jadwal::create([
            ...$data,
            'semester_id' => $semester->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal kelas berhasil ditambahkan dan disinkronkan ke seluruh tampilan.']);

        return back();
    }

    public function update(Request $request, Jadwal $jadwal): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $data = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'mata_pelajaran_id' => ['required', 'exists:mata_pelajaran,id'],
            'guru_id' => ['nullable', 'exists:guru,id'],
            'hari' => ['required', 'integer', 'between:1,6'],
            'pekan' => ['required', 'in:ganjil,genap'],
            'jam_ke_mulai' => ['required', 'integer', 'between:1,12'],
            'jam_ke_selesai' => ['required', 'integer', 'gte:jam_ke_mulai', 'lte:12'],
            'ruang' => ['nullable', 'string', 'max:80'],
        ]);

        $jadwal->update($data);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal kelas berhasil diperbarui dan disinkronkan.']);

        return back();
    }

    public function destroy(Jadwal $jadwal): RedirectResponse
    {
        Gate::authorize('kelola-master');
        $jadwal->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal kelas berhasil dihapus.']);

        return back();
    }
}
