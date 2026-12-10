<?php

namespace App\Services;

use App\Enums\Peran;
use App\Models\AbsensiHarian;
use App\Models\AgendaKelas;
use App\Models\Jadwal;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

/**
 * Menghasilkan daftar pemberitahuan aktif ("Belum Mengisi") secara real-time
 * sesuai peran pengguna:
 * - Guru: slot jadwal mengajarnya yang belum diisi materi agenda.
 * - KM / Sekretaris: hari sekolah yang belum diinput absensi harian kelasnya.
 * - Wali Kelas: kolom agenda kosong & absensi belum masuk di kelas perwaliannya.
 * - Pimpinan / Admin / Developer: ringkasan slot agenda & absensi sekolah hari ini yang belum terisi.
 */
class PemberitahuanService
{
    public function __construct(
        private readonly KalenderPekanService $kalender,
        private readonly RekapKelasService $rekap,
    ) {}

    /**
     * Daftar tanggungan "belum mengisi" yang aktif saat ini untuk pengguna.
     *
     * @return Collection<int, array{id: string, judul: string, pesan: string, tautan: string, jenis: string, dibaca: bool, waktu: string, wajib: bool}>
     */
    public function tanggunganBelumMengisi(User $user): Collection
    {
        $user->loadMissing(['guru', 'siswa']);
        $sekarang = now();
        $semester = Semester::aktif();
        $item = collect();

        if (! $semester) {
            return $item;
        }

        // Rentang cek aktif: dari awal minggu ini (atau awal semester) s.d. hari ini
        $awalMinggu = $sekarang->copy()->startOfWeek();
        if ($awalMinggu->lt($semester->tanggal_mulai)) {
            $awalMinggu = $semester->tanggal_mulai->copy();
        }

        // 1. GURU MAPEL: Cek slot mengajar miliknya di minggu berjalan yang belum diisi materi
        if ($user->guru) {
            $jadwalGuru = Jadwal::query()
                ->where('semester_id', $semester->id)
                ->where('guru_id', $user->guru->id)
                ->with(['kelas', 'mataPelajaran'])
                ->orderBy('jam_ke_mulai')
                ->get()
                ->reject(fn (Jadwal $j) => $j->mataPelajaran?->adalahPkl() ?? false)
                ->groupBy(fn (Jadwal $j) => $j->pekan.'-'.$j->hari);

            if ($jadwalGuru->isNotEmpty()) {
                $agendaGuru = AgendaKelas::query()
                    ->where('guru_id', $user->guru->id)
                    ->whereBetween('tanggal', [$awalMinggu->toDateString(), $sekarang->toDateString()])
                    ->get()
                    ->groupBy(fn (AgendaKelas $a) => $a->tanggal->toDateString());

                foreach (CarbonPeriod::create($awalMinggu, $sekarang) as $tgl) {
                    $status = $this->kalender->statusTanggal($tgl, $semester);
                    if ($status['pekan'] === 'libur') {
                        continue;
                    }
                    $slotHari = $jadwalGuru->get($status['pekan'].'-'.$tgl->dayOfWeekIso, collect());
                    $agendaHari = $agendaGuru->get($tgl->toDateString(), collect());

                    foreach ($slotHari as $j) {
                        // Jangan tagih guru jika kelas tersebut sedang melaksanakan PKL pada tanggal tsb
                        if ($j->kelas?->sedangPklPada($tgl)) {
                            continue;
                        }
                        $terisiMateri = $agendaHari->contains(function (AgendaKelas $a) use ($j) {
                            $cocokSlot = $a->jadwal_id === $j->id
                                || ($a->kelas_id === $j->kelas_id
                                    && $a->jam_ke_mulai <= $j->jam_ke_selesai
                                    && $a->jam_ke_selesai >= $j->jam_ke_mulai);

                            return $cocokSlot && ($a->pokok_bahasan !== null || $a->diparaf_pada !== null);
                        });

                        if (! $terisiMateri) {
                            $hariLabel = $tgl->isToday() ? 'Hari ini' : $tgl->translatedFormat('l, d M');
                            $item->push([
                                'id' => 'wajib-guru-'.$j->id.'-'.$tgl->toDateString(),
                                'judul' => "Belum Mengisi Agenda — {$j->kelas?->nama}",
                                'pesan' => "{$j->mataPelajaran?->nama} (Jam ke-{$j->jam_ke_mulai}–{$j->jam_ke_selesai}) • {$hariLabel}",
                                'tautan' => "/agenda-kelas?kelas_id={$j->kelas_id}&tanggal={$tgl->toDateString()}",
                                'jenis' => 'peringatan',
                                'dibaca' => false,
                                'waktu' => $hariLabel,
                                'wajib' => true,
                            ]);
                        }
                    }
                }
            }

            // 2. WALI KELAS: Cek slot kosong guru mapel & absensi belum masuk di kelas perwaliannya (kecuali kelas sedang PKL hari ini)
            $kelasWali = $user->guru->kelasWaliAktif();
            if ($kelasWali && ! $kelasWali->sedangPklPada($sekarang)) {
                $kosongBulanIni = $this->kalender->deteksiAgendaKosong(
                    $kelasWali,
                    $sekarang->copy()->startOfMonth(),
                    $sekarang,
                    $semester,
                );
                if ($kosongBulanIni->isNotEmpty()) {
                    $terbaru = $kosongBulanIni->last();
                    $item->push([
                        'id' => 'wajib-wali-kosong-'.$kelasWali->id,
                        'judul' => "{$kosongBulanIni->count()} Agenda Kelas {$kelasWali->nama} Belum Diisi",
                        'pesan' => "Terdapat guru mapel di kelas perwalian Anda yang belum mengisi agenda bulan ini.",
                        'tautan' => "/agenda-perwalian?kelas_id={$kelasWali->id}&tanggal={$terbaru['tanggal']}",
                        'jenis' => 'peringatan',
                        'dibaca' => false,
                        'waktu' => 'Bulan ini',
                        'wajib' => true,
                    ]);
                }

                $statusHariIni = $this->kalender->statusTanggal($sekarang, $semester);
                if ($statusHariIni['pekan'] !== 'libur') {
                    $absenHariIni = AbsensiHarian::where('kelas_id', $kelasWali->id)
                        ->whereDate('tanggal', $sekarang->toDateString())
                        ->exists();
                    if (! $absenHariIni) {
                        $item->push([
                            'id' => 'wajib-wali-absen-'.$kelasWali->id.'-'.$sekarang->toDateString(),
                            'judul' => "Absensi {$kelasWali->nama} Hari Ini Belum Masuk",
                            'pesan' => 'KM / Sekretaris belum menginput daftar hadir harian kelas Anda hari ini.',
                            'tautan' => "/absensi-siswa?kelas_id={$kelasWali->id}&tanggal={$sekarang->toDateString()}",
                            'jenis' => 'peringatan',
                            'dibaca' => false,
                            'waktu' => 'Hari ini',
                            'wajib' => true,
                        ]);
                    }
                }

                $pengingat = $this->rekap->statusPengingat($sekarang);
                if ($pengingat['pesan_triwulan']) {
                    $item->push([
                        'id' => 'wajib-audit-triwulan-'.$kelasWali->id,
                        'judul' => "Audit Pengawas 3 Bulanan — {$kelasWali->nama}",
                        'pesan' => $pengingat['pesan_triwulan'],
                        'tautan' => "/rekap?kelas_id={$kelasWali->id}&rentang=triwulan",
                        'jenis' => 'audit',
                        'dibaca' => false,
                        'waktu' => 'Periode Audit',
                        'wajib' => true,
                    ]);
                } elseif ($pengingat['pesan_bulanan']) {
                    $item->push([
                        'id' => 'wajib-rekap-bulanan-'.$kelasWali->id,
                        'judul' => "Pemeriksaan Akhir Bulan — {$kelasWali->nama}",
                        'pesan' => $pengingat['pesan_bulanan'],
                        'tautan' => "/rekap?kelas_id={$kelasWali->id}&rentang=bulanan",
                        'jenis' => 'peringatan',
                        'dibaca' => false,
                        'waktu' => 'Akhir Bulan',
                        'wajib' => true,
                    ]);
                }
            }
        }

        // 3. SISWA PERWAKILAN (KM & SEKRETARIS): Cek hari di minggu berjalan yang belum input absensi
        if ($user->peran === Peran::Siswa && $user->siswa) {
            $keanggotaan = $user->siswa->keanggotaanAktif();
            if ($keanggotaan && $keanggotaan->bolehInputAbsensi()) {
                $kelas = $keanggotaan->kelas;
                $tanggalSudahAbsen = AbsensiHarian::query()
                    ->where('kelas_id', $kelas->id)
                    ->whereBetween('tanggal', [$awalMinggu->toDateString(), $sekarang->toDateString()])
                    ->pluck('tanggal')
                    ->map(fn ($d) => $d->toDateString())
                    ->all();

                foreach (CarbonPeriod::create($awalMinggu, $sekarang) as $tgl) {
                    if ($kelas->sedangPklPada($tgl)) {
                        continue;
                    }
                    $status = $this->kalender->statusTanggal($tgl, $semester);
                    if ($status['pekan'] === 'libur') {
                        continue;
                    }
                    if (! in_array($tgl->toDateString(), $tanggalSudahAbsen, true)) {
                        $hariLabel = $tgl->isToday() ? 'Hari ini' : $tgl->translatedFormat('l, d M');
                        $item->push([
                            'id' => 'wajib-absen-'.$kelas->id.'-'.$tgl->toDateString(),
                            'judul' => "Belum Input Absensi — {$kelas->nama}",
                            'pesan' => "Sebagai ".str_replace('_', ' ', $keanggotaan->jabatan).", mohon isi daftar hadir siswa untuk {$hariLabel}.",
                            'tautan' => "/absensi-siswa?kelas_id={$kelas->id}&tanggal={$tgl->toDateString()}",
                            'jenis' => 'peringatan',
                            'dibaca' => false,
                            'waktu' => $hariLabel,
                            'wajib' => true,
                        ]);
                    }
                }
            }
        }

        // 4. AKSES PENUH (Admin / Pimpinan / Developer): Ringkasan siapa yang belum mengisi hari ini
        if ($user->aksesPenuh()) {
            $statusHariIni = $this->kalender->statusTanggal($sekarang, $semester);
            if ($statusHariIni['pekan'] !== 'libur') {
                $ta = TahunAjaran::aktif();
                $kelasAktifIds = $ta
                    ? $ta->kelas()->get()->reject(fn ($k) => $k->sedangPklPada($sekarang))->pluck('id')->all()
                    : [];

                $totalJadwalHariIni = Jadwal::where('semester_id', $semester->id)
                    ->where('hari', $sekarang->dayOfWeekIso)
                    ->where('pekan', $statusHariIni['pekan'])
                    ->whereIn('kelas_id', $kelasAktifIds)
                    ->count();

                $agendaTerisiHariIni = AgendaKelas::whereDate('tanggal', $sekarang->toDateString())
                    ->whereIn('kelas_id', $kelasAktifIds)
                    ->whereNotNull('pokok_bahasan')
                    ->count();

                $belumAgenda = max(0, $totalJadwalHariIni - $agendaTerisiHariIni);
                if ($belumAgenda > 0) {
                    $item->push([
                        'id' => 'wajib-admin-agenda-'.$sekarang->toDateString(),
                        'judul' => "{$belumAgenda} Slot Jadwal Hari Ini Belum Diisi Guru",
                        'pesan' => "Dari {$totalJadwalHariIni} jadwal PBM aktif hari ini, {$belumAgenda} slot belum memiliki catatan agenda.",
                        'tautan' => '/agenda-perwalian?tanggal='.$sekarang->toDateString(),
                        'jenis' => 'peringatan',
                        'dibaca' => false,
                        'waktu' => 'Hari ini',
                        'wajib' => true,
                    ]);
                }

                $totalKelas = count($kelasAktifIds);
                $sudahAbsen = AbsensiHarian::whereDate('tanggal', $sekarang->toDateString())
                    ->whereIn('kelas_id', $kelasAktifIds)
                    ->count();
                $belumAbsen = max(0, $totalKelas - $sudahAbsen);
                if ($belumAbsen > 0) {
                    $item->push([
                        'id' => 'wajib-admin-absen-'.$sekarang->toDateString(),
                        'judul' => "{$belumAbsen} Kelas Belum Input Absensi Hari Ini",
                        'pesan' => "KM/Sekretaris pada {$belumAbsen} dari {$totalKelas} kelas belum mengisi daftar hadir hari ini.",
                        'tautan' => '/absensi-siswa?tanggal='.$sekarang->toDateString(),
                        'jenis' => 'peringatan',
                        'dibaca' => false,
                        'waktu' => 'Hari ini',
                        'wajib' => true,
                    ]);
                }
            }
        }

        return $item->values();
    }

    /**
     * Gabungkan tanggungan belum mengisi (prioritas paling atas) dengan notifikasi tersimpan di DB.
     *
     * @return array{belum_dibaca: int, daftar: Collection<int, array<string, mixed>>}
     */
    public function ringkasanUntukPengguna(User $user, int $limit = 10): array
    {
        $tanggungan = $this->tanggunganBelumMengisi($user);

        $tersimpan = $user->notifications()
            ->limit($limit)
            ->get()
            ->map(fn ($n) => [
                'id' => (string) $n->id,
                'judul' => $n->data['judul'] ?? 'Pemberitahuan',
                'pesan' => $n->data['pesan'] ?? '',
                'tautan' => $n->data['tautan'] ?? null,
                'jenis' => $n->data['jenis'] ?? 'info',
                'dibaca' => $n->read_at !== null,
                'waktu' => $n->created_at?->diffForHumans(),
                'wajib' => false,
            ]);

        $belumDibacaTotal = $tanggungan->count() + $user->unreadNotifications()->count();
        $gabungan = $tanggungan->concat($tersimpan)->take($limit)->values();

        return [
            'belum_dibaca' => $belumDibacaTotal,
            'daftar' => $gabungan,
        ];
    }
}
