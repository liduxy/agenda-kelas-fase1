<?php

namespace App\Http\Controllers;

use App\Concerns\PencarianSemuaKolom;
use App\Enums\Peran;
use App\Models\Guru;
use App\Models\Jadwal;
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

        $semester = Semester::aktif();
        $pekanSekarang = $this->kalender->statusTanggal(now(), $semester)['pekan'];
        $pekan = in_array($request->string('pekan')->toString(), ['ganjil', 'genap'], true)
            ? $request->string('pekan')->toString()
            : ($pekanSekarang === 'genap' ? 'genap' : 'ganjil');

        $daftarGuru = Guru::query()->orderBy('nama')->get(['id', 'kode_guru', 'nama', 'nip']);

        // Guru biasa hanya melihat jadwalnya sendiri; akses penuh & siswa dapat memilih guru
        $hanyaDiriSendiri = $user->peran === Peran::Guru && $user->guru !== null;
        $guruId = $hanyaDiriSendiri
            ? $user->guru->id
            : ($request->filled('guru_id') ? $request->integer('guru_id') : $daftarGuru->first()?->id);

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
            'kelas.nama',
            'mataPelajaran.nama',
            'mataPelajaran.kode',
            'guru.nama',
        ]);

        $jadwal = $query->get()->map(fn (Jadwal $j) => [
            'id' => $j->id,
            'kelas_id' => $j->kelas_id,
            'kelas' => $j->kelas?->nama ?? '-',
            'mata_pelajaran' => $j->mataPelajaran?->nama ?? '-',
            'kode_mapel' => $j->mataPelajaran?->kode ?? '-',
            'guru' => $j->guru?->nama ?? '-',
            'hari' => $j->hari,
            'nama_hari' => KalenderPekanService::NAMA_HARI[$j->hari] ?? '-',
            'pekan' => $j->pekan,
            'jam_ke_mulai' => $j->jam_ke_mulai,
            'jam_ke_selesai' => $j->jam_ke_selesai,
            'jumlah_jam' => $j->jumlah_jam,
        ]);

        return Inertia::render('jadwal/guru', [
            'jadwal' => $jadwal,
            'daftarGuru' => $hanyaDiriSendiri
                ? $daftarGuru->where('id', $guruId)->values()
                : $daftarGuru,
            'hanyaDiriSendiri' => $hanyaDiriSendiri,
            'filter' => [
                'guru_id' => $guruId,
                'pekan' => $pekan,
                'cari' => $cari,
                'pekan_hari_ini' => $pekanSekarang,
            ],
        ]);
    }
}
