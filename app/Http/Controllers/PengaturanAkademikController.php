<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Models\KalenderKhusus;
use App\Models\MataPelajaran;
use App\Models\PengaturanSistem;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Services\ImporExcelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengaturanAkademikController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('kelola-master');

        return Inertia::render('master/pengaturan-akademik', [
            'tahunAjaran' => TahunAjaran::with('semester.kalenderKhusus')->orderByDesc('nama')->get(),
            'mataPelajaran' => MataPelajaran::query()->orderBy('nama')->get(),
            'pengguna' => User::query()
                ->whereIn('peran', [Peran::Developer->value, Peran::Admin->value, Peran::Pimpinan->value])
                ->orderBy('nama')
                ->get(['id', 'nama', 'email', 'peran', 'jabatan', 'no_whatsapp', 'aktif']),
            'opsiPeran' => [
                ['value' => Peran::Admin->value, 'label' => Peran::Admin->label()],
                ['value' => Peran::Pimpinan->value, 'label' => Peran::Pimpinan->label()],
                ['value' => Peran::Developer->value, 'label' => Peran::Developer->label()],
            ],
            'urlAplikasiPkl' => PengaturanSistem::urlAplikasiPkl() ?? '',
        ]);
    }

    public function simpanSemester(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $data = $request->validate([
            'id' => ['required', 'exists:semester,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'tanggal_mulai_pekan' => ['required', 'date'],
            'aktif' => ['boolean'],
        ]);

        $semester = Semester::findOrFail($data['id']);
        if (! empty($data['aktif'])) {
            Semester::query()->update(['aktif' => false]);
            TahunAjaran::query()->update(['aktif' => false]);
            $semester->tahunAjaran()->update(['aktif' => true]);
        }

        $semester->update([
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'tanggal_mulai_pekan' => $data['tanggal_mulai_pekan'],
            'aktif' => (bool) ($data['aktif'] ?? $semester->aktif),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Pengaturan semester & pekan berhasil disimpan.']);

        return back();
    }

    public function tambahKalenderKhusus(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $data = $request->validate([
            'semester_id' => ['required', 'exists:semester,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'gte:tanggal_mulai'],
            'jenis' => ['required', 'in:libur,pekan_ganjil,pekan_genap'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        KalenderKhusus::create($data);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kalender khusus berhasil ditambahkan.']);

        return back();
    }

    public function hapusKalenderKhusus(KalenderKhusus $kalenderKhusus): RedirectResponse
    {
        Gate::authorize('kelola-master');
        $kalenderKhusus->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Kalender khusus dihapus.']);

        return back();
    }

    public function tambahMapel(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:mata_pelajaran,kode'],
            'nama' => ['required', 'string', 'max:255'],
            'kelompok' => ['nullable', 'string', 'max:50'],
        ]);

        MataPelajaran::create($data);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mata pelajaran berhasil ditambahkan.']);

        return back();
    }

    public function hapusMapel(MataPelajaran $mataPelajaran): RedirectResponse
    {
        Gate::authorize('kelola-master');
        $mataPelajaran->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Mata pelajaran dihapus.']);

        return back();
    }

    public function tambahPengguna(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:pengguna,email'],
            'password' => ['required', 'string', 'min:6'],
            'peran' => ['required', 'in:developer,admin,pimpinan'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'no_whatsapp' => ['nullable', 'string', 'max:20'],
        ]);

        User::create([
            'nama' => $data['nama'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'peran' => Peran::from($data['peran']),
            'jabatan' => $data['jabatan'] ?? null,
            'no_whatsapp' => $data['no_whatsapp'] ?? null,
            'email_verified_at' => now(),
            'aktif' => true,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Akun pengguna berhasil dibuat.']);

        return back();
    }

    public function imporExcel(Request $request, ImporExcelService $impor): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $request->validate([
            'jenis' => ['required', 'in:guru,siswa,jadwal'],
            'berkas' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ]);

        $path = $request->file('berkas')->getRealPath();
        $hasil = match ($request->string('jenis')->toString()) {
            'guru' => $impor->imporGuru($path),
            'siswa' => $impor->imporSiswa($path),
            'jadwal' => $impor->imporJadwal($path),
        };

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Impor selesai: {$hasil['berhasil']} baris diproses, {$hasil['dilewati']} dilewati.",
        ]);

        return back();
    }

    public function unduhTemplate(string $jenis, ImporExcelService $impor): StreamedResponse
    {
        Gate::authorize('kelola-master');
        abort_unless(in_array($jenis, ['guru', 'siswa', 'jadwal'], true), 404);

        return $impor->unduhTemplateCsv($jenis);
    }

    public function simpanPengaturanSistem(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $data = $request->validate([
            'url_aplikasi_pkl' => ['nullable', 'url', 'max:500'],
        ]);

        PengaturanSistem::simpan('url_aplikasi_pkl', $data['url_aplikasi_pkl'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Tautan Aplikasi PKL berhasil disimpan.']);

        return back();
    }
}
