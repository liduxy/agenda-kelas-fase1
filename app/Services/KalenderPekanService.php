<?php

namespace App\Services;

use App\Models\AgendaKelas;
use App\Models\Jadwal;
use App\Models\KalenderKhusus;
use App\Models\Kelas;
use App\Models\Semester;
use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class KalenderPekanService
{
    public const NAMA_HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    /**
     * Tentukan status pekan untuk suatu tanggal: 'ganjil', 'genap', atau 'libur'.
     *
     * @return array{pekan: 'ganjil'|'genap'|'libur', keterangan: string|null, semester_id: int|null}
     */
    public function statusTanggal(CarbonInterface $tanggal, ?Semester $semester = null): array
    {
        // Sabtu (6) dan Minggu (7) libur PBM reguler
        if ($tanggal->dayOfWeekIso >= 6) {
            return ['pekan' => 'libur', 'keterangan' => 'Akhir Pekan', 'semester_id' => $semester?->id];
        }

        $semester ??= Semester::untukTanggal($tanggal) ?? Semester::aktif();

        if (! $semester) {
            return ['pekan' => 'ganjil', 'keterangan' => null, 'semester_id' => null];
        }

        // Cek kalender khusus (libur atau override pekan)
        /** @var KalenderKhusus|null $khusus */
        $khusus = $semester->kalenderKhusus()
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->whereDate('tanggal_selesai', '>=', $tanggal)
            ->first();

        if ($khusus) {
            if ($khusus->jenis === 'libur') {
                return ['pekan' => 'libur', 'keterangan' => $khusus->keterangan ?? 'Hari Libur', 'semester_id' => $semester->id];
            }

            return [
                'pekan' => $khusus->jenis === 'pekan_genap' ? 'genap' : 'ganjil',
                'keterangan' => $khusus->keterangan,
                'semester_id' => $semester->id,
            ];
        }

        // Hitung selisih minggu dari Senin minggu awal pekan 1 (ganjil)
        $awalPekan = $semester->tanggal_mulai_pekan->copy()->startOfWeek(CarbonInterface::MONDAY);
        $mingguTanggal = $tanggal->copy()->startOfWeek(CarbonInterface::MONDAY);
        $selisihMinggu = (int) $awalPekan->diffInWeeks($mingguTanggal, false);

        // Minggu 0 = ganjil, 1 = genap, 2 = ganjil, dst.
        $pekan = (abs($selisihMinggu) % 2 === 0) ? 'ganjil' : 'genap';

        return ['pekan' => $pekan, 'keterangan' => null, 'semester_id' => $semester->id];
    }

    /**
     * Daftar slot jadwal yang belum terisi agendanya ("kolom kosong") pada rentang tanggal untuk suatu kelas.
     *
     * @return Collection<int, array{tanggal: string, hari: string, pekan: string, jadwal_id: int, jam_ke_mulai: int, jam_ke_selesai: int, mata_pelajaran: string, guru: string, guru_id: int|null}>
     */
    public function deteksiAgendaKosong(Kelas $kelas, CarbonInterface $mulai, CarbonInterface $selesai, ?Semester $semester = null): Collection
    {
        $semester ??= Semester::aktif();
        if (! $semester) {
            return collect();
        }

        $jadwalSemua = Jadwal::query()
            ->where('semester_id', $semester->id)
            ->where('kelas_id', $kelas->id)
            ->with(['mataPelajaran', 'guru'])
            ->orderBy('jam_ke_mulai')
            ->get()
            ->reject(fn (Jadwal $j) => $j->mataPelajaran?->adalahPkl() ?? false)
            ->groupBy(fn (Jadwal $j) => $j->pekan.'-'.$j->hari);

        $agendaTerisi = AgendaKelas::query()
            ->where('kelas_id', $kelas->id)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->get()
            ->groupBy(fn (AgendaKelas $a) => $a->tanggal->toDateString());

        $batasAkhir = $selesai->isFuture() ? now()->startOfDay() : $selesai;
        $kosong = collect();

        foreach (CarbonPeriod::create($mulai, $batasAkhir) as $tgl) {
            // Lewati tanggal ketika kelas sedang dalam masa PKL (sedangkan tanggal pra-PKL tetap diperiksa)
            if ($kelas->sedangPklPada($tgl)) {
                continue;
            }

            $status = $this->statusTanggal($tgl, $semester);
            if ($status['pekan'] === 'libur') {
                continue;
            }

            $kunci = $status['pekan'].'-'.$tgl->dayOfWeekIso;
            $slotHariIni = $jadwalSemua->get($kunci, collect());
            $agendaHariIni = $agendaTerisi->get($tgl->toDateString(), collect());

            foreach ($slotHariIni as $jadwal) {
                $sudahAda = $agendaHariIni->contains(function (AgendaKelas $a) use ($jadwal) {
                    if ($a->jadwal_id === $jadwal->id) {
                        return true;
                    }

                    // Cek tumpang tindih jam pelajaran jika diisi manual tanpa jadwal_id
                    return $a->jam_ke_mulai <= $jadwal->jam_ke_selesai
                        && $a->jam_ke_selesai >= $jadwal->jam_ke_mulai;
                });

                if (! $sudahAda) {
                    $kosong->push([
                        'tanggal' => $tgl->toDateString(),
                        'hari' => self::NAMA_HARI[$tgl->dayOfWeekIso] ?? '-',
                        'pekan' => $status['pekan'],
                        'jadwal_id' => $jadwal->id,
                        'jam_ke_mulai' => $jadwal->jam_ke_mulai,
                        'jam_ke_selesai' => $jadwal->jam_ke_selesai,
                        'mata_pelajaran' => $jadwal->mataPelajaran?->nama ?? '-',
                        'guru' => $jadwal->guru?->nama ?? '-',
                        'guru_id' => $jadwal->guru_id,
                    ]);
                }
            }
        }

        return $kosong;
    }
}
