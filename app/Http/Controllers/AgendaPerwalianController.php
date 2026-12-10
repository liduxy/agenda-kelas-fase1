<?php

namespace App\Http\Controllers;

use App\Models\AgendaKelas;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Semester;
use App\Notifications\PengingatAgendaNotification;
use App\Services\KalenderPekanService;
use App\Services\WhatsappService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman khusus Mentoring Wali Kelas (& Supervisi Pimpinan/Admin).
 *
 * Wali kelas HANYA memantau hasil pengisian guru mapel di kelas perwaliannya:
 * - TIDAK BISA mengisi atau mengedit materi/pokok bahasan/tugas guru lain.
 * - Untuk jam kosong, wali kelas cukup menandai status (guru_tidak_hadir / kegiatan_sekolah) + keterangan.
 * - Wali kelas dan pimpinan bisa memberi catatan mentoring pada agenda guru mapel.
 * - Bisa mengirim pengingat langsung ke guru mapel yang belum mengisi agenda.
 */
class AgendaPerwalianController extends Controller
{
    public function __construct(private readonly KalenderPekanService $kalender) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing('guru');

        $kelasWali = $user->guru?->kelasWaliAktif();

        // Hanya wali kelas atau akses penuh yang boleh membuka halaman mentoring perwalian
        abort_unless($user->aksesPenuh() || $kelasWali !== null, 403, 'Halaman ini khusus Wali Kelas atau Pimpinan/Admin.');

        $daftarKelas = $user->aksesPenuh()
            ? Kelas::query()->with('waliKelas')->orderBy('nama')->get()
            : collect([$kelasWali->load('waliKelas')]);

        $kelasId = $user->aksesPenuh()
            ? ($request->filled('kelas_id') ? $request->integer('kelas_id') : ($kelasWali?->id ?? $daftarKelas->first()?->id))
            : $kelasWali->id;

        $kelasTerpilih = $daftarKelas->firstWhere('id', $kelasId);
        if ($kelasTerpilih) {
            Gate::authorize('mentoring-kelas', $kelasTerpilih);
        }

        $tanggal = Carbon::parse($request->string('tanggal')->toString() ?: now()->toDateString());
        $semester = Semester::untukTanggal($tanggal) ?? Semester::aktif();
        $statusTanggal = $this->kalender->statusTanggal($tanggal, $semester);
        $cari = strtolower(trim($request->string('cari')->toString()));

        $sedangPklTanggalIni = $kelasTerpilih?->sedangPklPada($tanggal) ?? false;

        $barisSlot = collect();
        if ($kelasTerpilih && ! $sedangPklTanggalIni && $semester && $statusTanggal['pekan'] !== 'libur') {
            $jadwalHariIni = Jadwal::query()
                ->where('semester_id', $semester->id)
                ->where('kelas_id', $kelasTerpilih->id)
                ->where('hari', $tanggal->dayOfWeekIso)
                ->where('pekan', $statusTanggal['pekan'])
                ->with(['mataPelajaran', 'guru.pengguna'])
                ->orderBy('jam_ke_mulai')
                ->get();

            $agendaHariIni = AgendaKelas::query()
                ->where('kelas_id', $kelasTerpilih->id)
                ->whereDate('tanggal', $tanggal->toDateString())
                ->with(['pengisi:id,nama', 'pengubah:id,nama', 'pemberiCatatan:id,nama', 'guru.pengguna'])
                ->get();

            $barisSlot = $jadwalHariIni->map(function (Jadwal $j) use ($agendaHariIni, $user) {
                /** @var AgendaKelas|null $agenda */
                $agenda = $agendaHariIni->firstWhere('jadwal_id', $j->id)
                    ?? $agendaHariIni->first(fn (AgendaKelas $a) => $a->jadwal_id === null
                        && $a->jam_ke_mulai <= $j->jam_ke_selesai
                        && $a->jam_ke_selesai >= $j->jam_ke_mulai);

                $materiTerisi = $agenda !== null && ($agenda->pokok_bahasan !== null || $agenda->diparaf_pada !== null);

                return [
                    'jadwal_id' => $j->id,
                    'jam_ke_mulai' => $j->jam_ke_mulai,
                    'jam_ke_selesai' => $j->jam_ke_selesai,
                    'mata_pelajaran' => $j->mataPelajaran?->nama ?? '-',
                    'kode_mapel' => $j->mataPelajaran?->kode ?? '-',
                    'guru_id' => $j->guru_id,
                    'guru' => $j->guru?->nama ?? 'Belum ditentukan',
                    'milik_saya_sendiri' => $user->guru !== null && $j->guru_id === $user->guru->id,
                    'kondisi' => $agenda === null
                        ? 'belum_diisi'
                        : ($materiTerisi ? 'terisi_guru' : 'ditandai_kosong'),
                    'agenda' => $agenda ? [
                        'id' => $agenda->id,
                        'status' => $agenda->status,
                        'program_diklat' => $agenda->program_diklat,
                        'pokok_bahasan' => $agenda->pokok_bahasan,
                        'jenis_tugas' => $agenda->jenis_tugas,
                        'tugas' => $agenda->tugas,
                        'catatan' => $agenda->catatan,
                        'paraf_url' => $agenda->diparaf_pada ? $agenda->guru?->pengguna?->url_tanda_tangan : null,
                        'diparaf_pada' => $agenda->diparaf_pada?->translatedFormat('d M Y H:i'),
                        'catatan_wali_kelas' => $agenda->catatan_wali_kelas,
                        'catatan_oleh_nama' => $agenda->pemberiCatatan?->nama,
                        'catatan_pada_label' => $agenda->catatan_pada?->translatedFormat('d M Y H:i'),
                        'diisi_oleh_nama' => $agenda->pengisi?->nama,
                        'diubah_oleh_nama' => $agenda->pengubah?->nama,
                        'diubah_pada_label' => $agenda->diubah_pada?->translatedFormat('d M Y H:i'),
                        'riwayat_perubahan' => $agenda->riwayat_perubahan ?? [],
                    ] : null,
                ];
            });

            if ($cari !== '') {
                $barisSlot = $barisSlot->filter(function (array $row) use ($cari) {
                    $gabung = strtolower(implode(' ', [
                        $row['mata_pelajaran'],
                        $row['kode_mapel'],
                        $row['guru'],
                        $row['kondisi'],
                        $row['agenda']['pokok_bahasan'] ?? '',
                        $row['agenda']['catatan'] ?? '',
                        $row['agenda']['catatan_wali_kelas'] ?? '',
                    ]));

                    return str_contains($gabung, $cari);
                })->values();
            }
        }

        return Inertia::render('agenda/perwalian', [
            'daftarKelas' => $daftarKelas->map(fn (Kelas $k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'wali_kelas' => $k->waliKelas?->nama,
                'sedang_pkl' => $k->sedangPklPada($tanggal),
            ])->values(),
            'kelasTerpilih' => $kelasTerpilih ? [
                'id' => $kelasTerpilih->id,
                'nama' => $kelasTerpilih->nama,
                'wali_kelas' => $kelasTerpilih->waliKelas?->nama,
                'sedang_pkl' => $sedangPklTanggalIni,
            ] : null,
            'tanggal' => [
                'iso' => $tanggal->toDateString(),
                'label' => $tanggal->translatedFormat('l, d F Y'),
                'pekan' => $statusTanggal['pekan'],
                'keterangan' => $statusTanggal['keterangan'],
            ],
            'barisSlot' => $barisSlot,
            'ringkasan' => [
                'total_slot' => $barisSlot->count(),
                'terisi_guru' => $barisSlot->where('kondisi', 'terisi_guru')->count(),
                'ditandai_kosong' => $barisSlot->where('kondisi', 'ditandai_kosong')->count(),
                'belum_diisi' => $barisSlot->where('kondisi', 'belum_diisi')->count(),
            ],
            'aksesPenuh' => $user->aksesPenuh(),
            'filter' => ['cari' => $request->string('cari')->toString()],
        ]);
    }

    /**
     * Wali kelas menandai status jam kosong + keterangan SAJA (tanpa bisa mengisi materi guru).
     * Guru pengampu tetap tercatat pada slot tsb agar ia tetap wajib/bisa mengisi materinya.
     */
    public function tandaiStatusKosong(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jadwal_id' => ['required', 'exists:jadwal,id'],
            'tanggal' => ['required', 'date'],
            'status' => ['required', 'in:guru_tidak_hadir,kegiatan_sekolah'],
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        $jadwal = Jadwal::with('kelas')->findOrFail($data['jadwal_id']);
        Gate::authorize('mentoring-kelas', $jadwal->kelas);

        $user = $request->user();
        $existing = AgendaKelas::where('jadwal_id', $jadwal->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->first();

        // Wali kelas tidak boleh menimpa materi jika guru pengampu sudah mengisinya!
        if ($existing && ($existing->pokok_bahasan !== null || $existing->diparaf_pada !== null)) {
            return back()->withErrors([
                'status' => 'Slot ini sudah diisi oleh guru pengampu. Wali kelas hanya dapat memberikan catatan mentoring.',
            ]);
        }

        $aksi = "Status '{$data['status']}' ditandai oleh {$user->nama} ({$user->peran->label()})";

        if ($existing) {
            $existing->update([
                'status' => $data['status'],
                'catatan' => $data['catatan'],
                'diubah_oleh' => $user->id,
                'diubah_pada' => now(),
                'riwayat_perubahan' => $existing->tambahRiwayat($user, $aksi),
            ]);
        } else {
            $agenda = new AgendaKelas([
                'kelas_id' => $jadwal->kelas_id,
                'jadwal_id' => $jadwal->id,
                'mata_pelajaran_id' => $jadwal->mata_pelajaran_id,
                'guru_id' => $jadwal->guru_id, // tetap atas nama guru pengampu jadwal!
                'tanggal' => $data['tanggal'],
                'jam_ke_mulai' => $jadwal->jam_ke_mulai,
                'jam_ke_selesai' => $jadwal->jam_ke_selesai,
                'status' => $data['status'],
                'catatan' => $data['catatan'],
                'diisi_oleh' => $user->id,
            ]);
            $agenda->riwayat_perubahan = $agenda->tambahRiwayat($user, $aksi);
            $agenda->save();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Status jam kosong & keterangan berhasil dicatat.']);

        return back();
    }

    /**
     * Wali kelas atau Pimpinan/Pengawas memberikan catatan mentoring pada agenda guru mapel
     * tanpa mengubah materi, tugas, ataupun paraf guru pengampu.
     */
    public function simpanCatatan(Request $request, AgendaKelas $agendaKelas): RedirectResponse
    {
        $agendaKelas->loadMissing('kelas');
        Gate::authorize('mentoring-kelas', $agendaKelas->kelas);

        $data = $request->validate([
            'catatan_wali_kelas' => ['nullable', 'string', 'max:1000'],
        ]);

        $user = $request->user();
        $isi = trim((string) ($data['catatan_wali_kelas'] ?? ''));

        $agendaKelas->update([
            'catatan_wali_kelas' => $isi !== '' ? $isi : null,
            'catatan_oleh' => $isi !== '' ? $user->id : null,
            'catatan_pada' => $isi !== '' ? now() : null,
            'riwayat_perubahan' => $agendaKelas->tambahRiwayat(
                $user,
                $isi !== '' ? 'Catatan mentoring diperbarui' : 'Catatan mentoring dihapus',
            ),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Catatan mentoring berhasil disimpan.']);

        return back();
    }

    /**
     * Kirim pengingat langsung ke guru pengampu yang belum mengisi agenda di kelas perwalian.
     */
    public function ingatkanGuru(Request $request, WhatsappService $whatsapp): RedirectResponse
    {
        $data = $request->validate([
            'jadwal_id' => ['required', 'exists:jadwal,id'],
            'tanggal' => ['required', 'date'],
        ]);

        $jadwal = Jadwal::with(['kelas', 'mataPelajaran', 'guru.pengguna'])->findOrFail($data['jadwal_id']);
        Gate::authorize('mentoring-kelas', $jadwal->kelas);

        $akunGuru = $jadwal->guru?->pengguna;
        if (! $akunGuru) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Guru pengampu belum memiliki akun pengguna aktif.']);

            return back();
        }

        $tglLabel = Carbon::parse($data['tanggal'])->translatedFormat('l, d F Y');
        $judul = "Pengingat Pengisian Agenda — Kelas {$jadwal->kelas->nama}";
        $pesan = "Mohon segera mengisi Agenda Kelas {$jadwal->kelas->nama} untuk mata pelajaran {$jadwal->mataPelajaran?->nama} "
            ."pada {$tglLabel} (Jam ke-{$jadwal->jam_ke_mulai} s.d. {$jadwal->jam_ke_selesai}).";

        $akunGuru->notify(new PengingatAgendaNotification(
            $judul,
            $pesan,
            '/agenda-kelas?tanggal='.$data['tanggal'],
        ));
        $whatsapp->kirim($akunGuru->no_whatsapp, "*{$judul}*\n{$pesan}");

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Pengingat berhasil dikirim ke {$jadwal->guru->nama}.",
        ]);

        return back();
    }
}
