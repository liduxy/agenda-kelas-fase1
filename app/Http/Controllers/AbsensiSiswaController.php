<?php

namespace App\Http\Controllers;

use App\Concerns\PencarianSemuaKolom;
use App\Enums\Peran;
use App\Models\AbsensiHarian;
use App\Models\AnggotaKelas;
use App\Models\Kelas;
use App\Models\KetidakhadiranSiswa;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AbsensiSiswaController extends Controller
{
    use PencarianSemuaKolom;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing(['guru', 'siswa']);

        $daftarKelas = Kelas::query()->orderBy('nama')->get(['id', 'nama', 'tingkat', 'wali_kelas_id', 'sedang_pkl', 'tanggal_mulai_pkl', 'tanggal_selesai_pkl']);
        $kelasSiswaId = $user->siswa?->keanggotaanAktif()?->kelas_id;
        $kelasWaliId = $user->guru?->kelasWaliAktif()?->id;

        if ($user->peran === Peran::Siswa && $kelasSiswaId) {
            $kelasTerpilih = $daftarKelas->firstWhere('id', $kelasSiswaId);
            $daftarKelas = $daftarKelas->where('id', $kelasSiswaId)->values();
        } else {
            $kelasId = $request->filled('kelas_id') ? $request->integer('kelas_id') : ($kelasWaliId ?? $daftarKelas->first()?->id);
            $kelasTerpilih = $daftarKelas->firstWhere('id', $kelasId);
        }

        $tanggal = Carbon::parse($request->string('tanggal')->toString() ?: now()->toDateString());
        $cari = $request->string('cari')->toString();

        $absensi = null;
        $daftarSiswa = collect();
        $ketidakhadiran = collect();
        $bolehInput = false;

        $sedangPklTanggalIni = $kelasTerpilih?->sedangPklPada($tanggal) ?? false;

        if ($kelasTerpilih && ! $sedangPklTanggalIni) {
            $bolehInput = Gate::allows('input-absensi', $kelasTerpilih);

            $absensi = AbsensiHarian::query()
                ->where('kelas_id', $kelasTerpilih->id)
                ->whereDate('tanggal', $tanggal->toDateString())
                ->with(['ketidakhadiran.siswa', 'pengisi:id,nama'])
                ->first();

            $daftarSiswa = AnggotaKelas::query()
                ->where('kelas_id', $kelasTerpilih->id)
                ->with('siswa')
                ->orderBy('nomor_urut')
                ->orderBy('id')
                ->get()
                ->map(fn (AnggotaKelas $a) => [
                    'siswa_id' => $a->siswa_id,
                    'nomor_urut' => $a->nomor_urut,
                    'nis' => $a->siswa?->nis,
                    'nama' => $a->siswa?->nama,
                    'jabatan' => $a->jabatan,
                ]);

            if ($absensi) {
                $qTidakHadir = KetidakhadiranSiswa::query()
                    ->where('absensi_harian_id', $absensi->id)
                    ->with('siswa');

                $this->terapkanPencarian($qTidakHadir, $cari, [
                    'status',
                    'keterangan',
                    'siswa.nis',
                    'siswa.nama',
                ]);

                $ketidakhadiran = $qTidakHadir->get()->map(fn (KetidakhadiranSiswa $k) => [
                    'id' => $k->id,
                    'siswa_id' => $k->siswa_id,
                    'nis' => $k->siswa?->nis,
                    'nama' => $k->siswa?->nama,
                    'status' => $k->status,
                    'keterangan' => $k->keterangan,
                ]);
            }
        }

        return Inertia::render('absensi/index', [
            'daftarKelas' => $daftarKelas->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'sedang_pkl' => $k->sedangPklPada($tanggal),
            ])->values(),
            'kelasTerpilih' => $kelasTerpilih ? [
                'id' => $kelasTerpilih->id,
                'nama' => $kelasTerpilih->nama,
                'sedang_pkl' => $sedangPklTanggalIni,
            ] : null,
            'tanggal' => [
                'iso' => $tanggal->toDateString(),
                'label' => $tanggal->translatedFormat('l, d F Y'),
            ],
            'absensi' => $absensi ? [
                'id' => $absensi->id,
                'libur' => $absensi->libur,
                'catatan' => $absensi->catatan,
                'pengisi' => $absensi->pengisi?->nama,
            ] : null,
            'daftarSiswa' => $daftarSiswa,
            'ketidakhadiran' => $ketidakhadiran,
            'bolehInput' => $bolehInput,
            'filter' => ['cari' => $cari],
        ]);
    }

    /** Tambah atau perbarui satu siswa yang sakit/izin/alfa. */
    public function simpanKetidakhadiran(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'tanggal' => ['required', 'date'],
            'siswa_id' => ['required', 'exists:siswa,id'],
            'status' => ['required', 'in:sakit,izin,alfa'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $kelas = Kelas::findOrFail($data['kelas_id']);
        Gate::authorize('input-absensi', $kelas);
        abort_if($kelas->sedangPklPada(Carbon::parse($data['tanggal'])), 422, 'Kelas sedang PKL pada tanggal tersebut — absensi dilakukan di Aplikasi PKL.');

        $absensi = AbsensiHarian::firstOrCreate(
            ['kelas_id' => $kelas->id, 'tanggal' => $data['tanggal']],
            ['libur' => false, 'diisi_oleh' => $request->user()->id],
        );
        $absensi->update(['libur' => false, 'diisi_oleh' => $request->user()->id]);

        KetidakhadiranSiswa::updateOrCreate(
            ['absensi_harian_id' => $absensi->id, 'siswa_id' => $data['siswa_id']],
            ['status' => $data['status'], 'keterangan' => $data['keterangan'] ?? null],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data absensi siswa berhasil disimpan.']);

        return back();
    }

    /** Tandai hari hadir semua atau libur. */
    public function simpanStatusHari(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'tanggal' => ['required', 'date'],
            'libur' => ['required', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $kelas = Kelas::findOrFail($data['kelas_id']);
        Gate::authorize('input-absensi', $kelas);
        abort_if($kelas->sedangPklPada(Carbon::parse($data['tanggal'])), 422, 'Kelas sedang PKL pada tanggal tersebut — absensi dilakukan di Aplikasi PKL.');

        AbsensiHarian::updateOrCreate(
            ['kelas_id' => $kelas->id, 'tanggal' => $data['tanggal']],
            [
                'libur' => $data['libur'],
                'catatan' => $data['catatan'] ?? null,
                'diisi_oleh' => $request->user()->id,
            ],
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status kehadiran hari ini berhasil disimpan.']);

        return back();
    }

    public function hapusKetidakhadiran(Request $request, KetidakhadiranSiswa $ketidakhadiran): RedirectResponse
    {
        $kelas = $ketidakhadiran->absensiHarian->kelas;
        Gate::authorize('input-absensi', $kelas);

        $ketidakhadiran->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data ketidakhadiran berhasil dihapus (siswa dianggap hadir).']);

        return back();
    }
}
