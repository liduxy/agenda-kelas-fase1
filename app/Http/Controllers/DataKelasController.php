<?php

namespace App\Http\Controllers;

use App\Concerns\PencarianSemuaKolom;
use App\Enums\Peran;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\ProgramKeahlian;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class DataKelasController extends Controller
{
    use PencarianSemuaKolom;

    public function index(Request $request): Response
    {
        Gate::authorize('lihat-direktori');

        $cari = $request->string('cari')->toString();
        $taAktif = TahunAjaran::aktif();

        $query = Kelas::query()
            ->when($taAktif, fn ($q) => $q->where('tahun_ajaran_id', $taAktif->id))
            ->with(['programKeahlian', 'konsentrasiKeahlian', 'waliKelas', 'anggota.siswa.pengguna'])
            ->withCount('anggota')
            ->orderBy('tingkat')
            ->orderBy('nama');

        $this->terapkanPencarian($query, $cari, [
            'nama',
            'tingkat',
            'programKeahlian.kode',
            'programKeahlian.nama',
            'konsentrasiKeahlian.kode',
            'konsentrasiKeahlian.nama',
            'waliKelas.nama',
        ]);

        $daftarKelas = $query->paginate(20)->withQueryString()->through(fn (Kelas $k) => [
            'id' => $k->id,
            'nama' => $k->nama,
            'tingkat' => $k->tingkat,
            'program_keahlian_id' => $k->program_keahlian_id,
            'program_kode' => $k->programKeahlian?->kode,
            'program_nama' => $k->programKeahlian?->nama,
            'konsentrasi_keahlian_id' => $k->konsentrasi_keahlian_id,
            'konsentrasi_kode' => $k->konsentrasiKeahlian?->kode,
            'wali_kelas_id' => $k->wali_kelas_id,
            'wali_kelas' => $k->waliKelas?->nama,
            'sedang_pkl' => $k->sedang_pkl,
            'sedang_pkl_hari_ini' => $k->sedangPklPada(now()),
            'tanggal_mulai_pkl' => $k->tanggal_mulai_pkl?->toDateString(),
            'tanggal_selesai_pkl' => $k->tanggal_selesai_pkl?->toDateString(),
            'jumlah_siswa' => $k->anggota_count,
            'perwakilan' => $k->anggota
                ->whereIn('jabatan', ['ketua_murid', 'sekretaris'])
                ->map(fn (AnggotaKelas $a) => [
                    'jabatan' => $a->jabatan,
                    'nama' => $a->siswa?->nama,
                ])->values(),
        ]);

        return Inertia::render('master/kelas', [
            'daftarKelas' => $daftarKelas,
            'programKeahlian' => ProgramKeahlian::with('konsentrasi')->orderBy('kode')->get(),
            'daftarGuru' => Guru::query()->orderBy('nama')->get(['id', 'kode_guru', 'nama']),
            'filter' => ['cari' => $cari],
        ]);
    }

    public function show(Request $request, Kelas $kelas): Response
    {
        Gate::authorize('lihat-direktori');

        $cari = $request->string('cari')->toString();
        $kelas->load(['programKeahlian', 'konsentrasiKeahlian', 'waliKelas', 'tahunAjaran']);

        $query = AnggotaKelas::query()
            ->where('kelas_id', $kelas->id)
            ->with('siswa.pengguna:id,email,aktif')
            ->orderBy('nomor_urut')
            ->orderBy('id');

        $this->terapkanPencarian($query, $cari, [
            'jabatan',
            'siswa.nis',
            'siswa.nisn',
            'siswa.nama',
            'siswa.pengguna.email',
        ]);

        $anggota = $query->get()->map(fn (AnggotaKelas $a) => [
            'id' => $a->id,
            'siswa_id' => $a->siswa_id,
            'nomor_urut' => $a->nomor_urut,
            'nis' => $a->siswa?->nis,
            'nisn' => $a->siswa?->nisn,
            'nama' => $a->siswa?->nama,
            'jenis_kelamin' => $a->siswa?->jenis_kelamin,
            'email' => $a->siswa?->pengguna?->email,
            'jabatan' => $a->jabatan,
        ]);

        return Inertia::render('master/kelas-detail', [
            'kelas' => [
                'id' => $kelas->id,
                'nama' => $kelas->nama,
                'tingkat' => $kelas->tingkat,
                'program' => $kelas->programKeahlian?->nama,
                'konsentrasi' => $kelas->konsentrasiKeahlian?->nama,
                'wali_kelas' => $kelas->waliKelas?->nama,
                'tahun_ajaran' => $kelas->tahunAjaran?->nama,
            ],
            'anggota' => $anggota,
            'filter' => ['cari' => $cari],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-master');
        $ta = TahunAjaran::aktif();
        abort_unless($ta !== null, 422, 'Belum ada tahun ajaran aktif.');

        $data = $request->validate([
            'program_keahlian_id' => ['required', 'exists:program_keahlian,id'],
            'konsentrasi_keahlian_id' => ['nullable', 'exists:konsentrasi_keahlian,id'],
            'tingkat' => ['required', 'in:X,XI,XII'],
            'nama' => [
                'required', 'string', 'max:30',
                Rule::unique('kelas', 'nama')->where('tahun_ajaran_id', $ta->id),
            ],
            'wali_kelas_id' => [
                'nullable', 'exists:guru,id',
                Rule::unique('kelas', 'wali_kelas_id')->where('tahun_ajaran_id', $ta->id),
            ],
        ]);

        Kelas::create([...$data, 'tahun_ajaran_id' => $ta->id]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas berhasil ditambahkan.']);

        return back();
    }

    public function update(Request $request, Kelas $kelas): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $data = $request->validate([
            'program_keahlian_id' => ['required', 'exists:program_keahlian,id'],
            'konsentrasi_keahlian_id' => ['nullable', 'exists:konsentrasi_keahlian,id'],
            'tingkat' => ['required', 'in:X,XI,XII'],
            'nama' => [
                'required', 'string', 'max:30',
                Rule::unique('kelas', 'nama')->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->ignore($kelas->id),
            ],
            'wali_kelas_id' => [
                'nullable', 'exists:guru,id',
                Rule::unique('kelas', 'wali_kelas_id')->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->ignore($kelas->id),
            ],
        ]);

        $kelas->update($data);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data kelas berhasil diperbarui.']);

        return back();
    }

    public function destroy(Kelas $kelas): RedirectResponse
    {
        Gate::authorize('kelola-master');
        $kelas->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kelas berhasil dihapus.']);

        return back();
    }

    /** Tambah siswa ke kelas (sekaligus buat akun login siswa). */
    public function tambahSiswa(Request $request, Kelas $kelas): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $data = $request->validate([
            'nis' => ['required', 'string', 'max:30', 'unique:siswa,nis'],
            'nisn' => ['nullable', 'string', 'max:20', 'unique:siswa,nisn'],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'email' => ['required', 'email', 'max:255', 'unique:pengguna,email'],
            'jabatan' => ['required', 'in:anggota,ketua_murid,sekretaris'],
        ]);

        // Pastikan maksimal 1 ketua_murid dan 1 sekretaris per kelas (2 perwakilan)
        if (in_array($data['jabatan'], ['ketua_murid', 'sekretaris'], true)) {
            $sudahAda = AnggotaKelas::where('kelas_id', $kelas->id)->where('jabatan', $data['jabatan'])->exists();
            if ($sudahAda) {
                return back()->withErrors(['jabatan' => 'Jabatan '.$data['jabatan'].' di kelas ini sudah terisi.']);
            }
        }

        DB::transaction(function () use ($data, $kelas) {
            $user = User::create([
                'nama' => $data['nama'],
                'email' => strtolower($data['email']),
                'password' => Hash::make('password'),
                'peran' => Peran::Siswa,
                'email_verified_at' => now(),
                'aktif' => true,
            ]);

            $siswa = Siswa::create([
                'pengguna_id' => $user->id,
                'nis' => $data['nis'],
                'nisn' => $data['nisn'] ?? null,
                'nama' => $data['nama'],
                'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
            ]);

            $nomorUrut = (int) AnggotaKelas::where('kelas_id', $kelas->id)->max('nomor_urut') + 1;

            AnggotaKelas::create([
                'kelas_id' => $kelas->id,
                'siswa_id' => $siswa->id,
                'nomor_urut' => $nomorUrut,
                'jabatan' => $data['jabatan'],
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Siswa berhasil ditambahkan ke kelas.']);

        return back();
    }

    /** Ubah jabatan perwakilan kelas (anggota / ketua_murid / sekretaris). */
    public function ubahJabatanSiswa(Request $request, Kelas $kelas, AnggotaKelas $anggota): RedirectResponse
    {
        Gate::authorize('kelola-master');
        abort_unless($anggota->kelas_id === $kelas->id, 404);

        $data = $request->validate([
            'jabatan' => ['required', 'in:anggota,ketua_murid,sekretaris'],
        ]);

        if (in_array($data['jabatan'], ['ketua_murid', 'sekretaris'], true)) {
            AnggotaKelas::where('kelas_id', $kelas->id)
                ->where('jabatan', $data['jabatan'])
                ->where('id', '!=', $anggota->id)
                ->update(['jabatan' => 'anggota']);
        }

        $anggota->update(['jabatan' => $data['jabatan']]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Jabatan siswa berhasil diperbarui.']);

        return back();
    }

    public function hapusSiswa(Kelas $kelas, AnggotaKelas $anggota): RedirectResponse
    {
        Gate::authorize('kelola-master');
        abort_unless($anggota->kelas_id === $kelas->id, 404);
        $anggota->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Siswa dihapus dari kelas.']);

        return back();
    }

    public function togglePkl(Request $request, Kelas $kelas): RedirectResponse
    {
        Gate::authorize('kelola-master');

        if ($request->hasAny(['sedang_pkl', 'tanggal_mulai_pkl', 'tanggal_selesai_pkl'])) {
            $data = $request->validate([
                'sedang_pkl' => ['required', 'boolean'],
                'tanggal_mulai_pkl' => ['nullable', 'date'],
                'tanggal_selesai_pkl' => ['nullable', 'date', 'after_or_equal:tanggal_mulai_pkl'],
            ]);
            $kelas->update([
                'sedang_pkl' => $data['sedang_pkl'],
                'tanggal_mulai_pkl' => $data['sedang_pkl'] ? ($data['tanggal_mulai_pkl'] ?? null) : null,
                'tanggal_selesai_pkl' => $data['sedang_pkl'] ? ($data['tanggal_selesai_pkl'] ?? null) : null,
            ]);
        } else {
            $aktifBaru = ! $kelas->sedang_pkl;
            $kelas->update([
                'sedang_pkl' => $aktifBaru,
                'tanggal_mulai_pkl' => $aktifBaru ? ($kelas->tanggal_mulai_pkl ?? now()->toDateString()) : null,
                'tanggal_selesai_pkl' => $aktifBaru ? $kelas->tanggal_selesai_pkl : null,
            ]);
        }

        $statusLabel = $kelas->sedang_pkl ? 'diaktifkan (Sedang PKL)' : 'dinonaktifkan (PBM di Sekolah)';
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Status PKL kelas {$kelas->nama} berhasil {$statusLabel}.",
        ]);

        return back();
    }
}
