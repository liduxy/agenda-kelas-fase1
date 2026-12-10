<?php

namespace App\Http\Controllers;

use App\Concerns\PencarianSemuaKolom;
use App\Enums\Peran;
use App\Models\Guru;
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

class DataGuruController extends Controller
{
    use PencarianSemuaKolom;

    public function index(Request $request): Response
    {
        Gate::authorize('lihat-direktori');

        $cari = $request->string('cari')->toString();
        $taAktif = TahunAjaran::aktif();

        $query = Guru::query()
            ->with([
                'pengguna:id,email,peran,no_whatsapp,tanda_tangan,aktif',
                'kelasWali' => fn ($q) => $q->when($taAktif, fn ($kq) => $kq->where('tahun_ajaran_id', $taAktif->id)),
            ])
            ->orderBy('nama');

        $this->terapkanPencarian($query, $cari, [
            'kode_guru',
            'nip',
            'nama',
            'status_kepegawaian',
            'no_hp',
            'pengguna.email',
            'kelasWali.nama',
        ]);

        $daftarGuru = $query->paginate(20)->withQueryString()->through(fn (Guru $g) => [
            'id' => $g->id,
            'kode_guru' => $g->kode_guru,
            'nip' => $g->nip,
            'nama' => $g->nama,
            'jenis_kelamin' => $g->jenis_kelamin,
            'status_kepegawaian' => $g->status_kepegawaian,
            'no_hp' => $g->no_hp,
            'email' => $g->pengguna?->email,
            'punya_paraf' => $g->pengguna?->tanda_tangan !== null,
            'kelas_wali' => $g->kelasWali->first()?->nama,
        ]);

        return Inertia::render('master/guru', [
            'daftarGuru' => $daftarGuru,
            'filter' => ['cari' => $cari],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $data = $request->validate([
            'kode_guru' => ['nullable', 'string', 'max:10', 'unique:guru,kode_guru'],
            'nip' => ['nullable', 'string', 'max:30', 'unique:guru,nip'],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'status_kepegawaian' => ['nullable', 'string', 'max:30'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255', 'unique:pengguna,email'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($data) {
            $penggunaId = null;
            if (! empty($data['email'])) {
                $user = User::create([
                    'nama' => $data['nama'],
                    'email' => strtolower($data['email']),
                    'password' => Hash::make($data['password'] ?: 'password'),
                    'peran' => Peran::Guru,
                    'no_whatsapp' => $data['no_hp'] ?? null,
                    'email_verified_at' => now(),
                    'aktif' => true,
                ]);
                $penggunaId = $user->id;
            }

            Guru::create([
                'pengguna_id' => $penggunaId,
                'kode_guru' => $data['kode_guru'] ?? null,
                'nip' => $data['nip'] ?? null,
                'nama' => $data['nama'],
                'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                'status_kepegawaian' => $data['status_kepegawaian'] ?? null,
                'no_hp' => $data['no_hp'] ?? null,
            ]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data guru berhasil ditambahkan.']);

        return back();
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        Gate::authorize('kelola-master');

        $data = $request->validate([
            'kode_guru' => ['nullable', 'string', 'max:10', Rule::unique('guru', 'kode_guru')->ignore($guru->id)],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('guru', 'nip')->ignore($guru->id)],
            'nama' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'status_kepegawaian' => ['nullable', 'string', 'max:30'],
            'no_hp' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('pengguna', 'email')->ignore($guru->pengguna_id)],
        ]);

        DB::transaction(function () use ($data, $guru) {
            $guru->update([
                'kode_guru' => $data['kode_guru'] ?? null,
                'nip' => $data['nip'] ?? null,
                'nama' => $data['nama'],
                'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                'status_kepegawaian' => $data['status_kepegawaian'] ?? null,
                'no_hp' => $data['no_hp'] ?? null,
            ]);

            if (! empty($data['email'])) {
                if ($guru->pengguna) {
                    $guru->pengguna->update([
                        'nama' => $data['nama'],
                        'email' => strtolower($data['email']),
                        'no_whatsapp' => $data['no_hp'] ?? null,
                    ]);
                } else {
                    $user = User::create([
                        'nama' => $data['nama'],
                        'email' => strtolower($data['email']),
                        'password' => Hash::make('password'),
                        'peran' => Peran::Guru,
                        'no_whatsapp' => $data['no_hp'] ?? null,
                        'email_verified_at' => now(),
                        'aktif' => true,
                    ]);
                    $guru->update(['pengguna_id' => $user->id]);
                }
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data guru berhasil diperbarui.']);

        return back();
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        Gate::authorize('kelola-master');
        $guru->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Data guru berhasil dihapus.']);

        return back();
    }
}
