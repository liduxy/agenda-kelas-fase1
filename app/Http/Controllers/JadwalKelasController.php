<?php

namespace App\Http\Controllers;

use App\Concerns\PencarianSemuaKolom;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Semester;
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

        $semester = Semester::aktif();
        $pekanSekarang = $this->kalender->statusTanggal(now(), $semester)['pekan'];
        $pekan = in_array($request->string('pekan')->toString(), ['ganjil', 'genap'], true)
            ? $request->string('pekan')->toString()
            : ($pekanSekarang === 'genap' ? 'genap' : 'ganjil');

        $daftarKelas = Kelas::query()
            ->with(['programKeahlian', 'konsentrasiKeahlian', 'waliKelas'])
            ->orderBy('nama')
            ->get();

        // Default kelas untuk siswa atau wali kelas
        $defaultKelasId = $user->siswa?->keanggotaanAktif()?->kelas_id
            ?? $user->guru?->kelasWaliAktif()?->id
            ?? $daftarKelas->first()?->id;

        $kelasId = $request->filled('kelas_id') ? $request->integer('kelas_id') : $defaultKelasId;
        $cari = $request->string('cari')->toString();

        $query = Jadwal::query()
            ->when($semester, fn ($q) => $q->where('semester_id', $semester->id))
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->where('pekan', $pekan)
            ->with(['kelas', 'mataPelajaran', 'guru'])
            ->orderBy('hari')
            ->orderBy('jam_ke_mulai');

        $this->terapkanPencarian($query, $cari, [
            'pekan',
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
            'mata_pelajaran' => $j->mataPelajaran?->nama ?? '-',
            'kode_mapel' => $j->mataPelajaran?->kode ?? '-',
            'guru_id' => $j->guru_id,
            'guru' => $j->guru?->nama ?? '-',
            'kode_guru' => $j->guru?->kode_guru,
            'hari' => $j->hari,
            'nama_hari' => KalenderPekanService::NAMA_HARI[$j->hari] ?? '-',
            'pekan' => $j->pekan,
            'jam_ke_mulai' => $j->jam_ke_mulai,
            'jam_ke_selesai' => $j->jam_ke_selesai,
        ]);

        return Inertia::render('jadwal/kelas', [
            'jadwal' => $jadwal,
            'daftarKelas' => $daftarKelas->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'tingkat' => $k->tingkat,
                'program' => $k->programKeahlian?->kode,
                'wali_kelas' => $k->waliKelas?->nama,
            ]),
            'jamPelajaran' => JamPelajaran::query()->orderBy('hari')->orderBy('jam_ke')->get(),
            'daftarMapel' => $user->aksesPenuh() ? MataPelajaran::query()->orderBy('nama')->get(['id', 'kode', 'nama']) : [],
            'daftarGuru' => $user->aksesPenuh() ? Guru::query()->orderBy('nama')->get(['id', 'kode_guru', 'nama']) : [],
            'filter' => [
                'kelas_id' => $kelasId,
                'pekan' => $pekan,
                'cari' => $cari,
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
        ]);

        Jadwal::create([
            ...$data,
            'semester_id' => $semester->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal kelas berhasil ditambahkan.']);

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
        ]);

        $jadwal->update($data);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jadwal kelas berhasil diperbarui.']);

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
