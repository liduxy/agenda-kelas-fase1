<?php

namespace App\Services;

use App\Models\AbsensiHarian;
use App\Models\AgendaKelas;
use App\Models\Kelas;
use App\Models\PemeriksaanRekap;
use App\Models\Semester;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class RekapKelasService
{
    public function __construct(private readonly KalenderPekanService $kalender) {}

    /**
     * Rekap lengkap untuk suatu kelas pada rentang tanggal (1 bulan atau 3 bulan).
     *
     * @return array<string, mixed>
     */
    public function buatRekap(Kelas $kelas, CarbonInterface $mulai, CarbonInterface $selesai): array
    {
        $kelas->loadMissing(['programKeahlian', 'konsentrasiKeahlian', 'waliKelas.pengguna', 'anggota.siswa']);
        $semester = Semester::untukTanggal($mulai) ?? Semester::aktif();

        // 1. Agenda dalam rentang
        $daftarAgenda = AgendaKelas::query()
            ->where('kelas_id', $kelas->id)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->with(['mataPelajaran', 'guru.pengguna'])
            ->orderBy('tanggal')
            ->orderBy('jam_ke_mulai')
            ->get();

        $agendaKosong = $this->kalender->deteksiAgendaKosong($kelas, $mulai, $selesai, $semester);

        // Analisis per mata pelajaran
        $analisisMapel = $daftarAgenda->groupBy('mata_pelajaran_id')->map(function ($items) {
            $first = $items->first();
            $jamTerisi = $items->where('status', 'terisi')->sum(fn (AgendaKelas $a) => $a->jumlah_jam);
            $jamTidakHadir = $items->where('status', 'guru_tidak_hadir')->sum(fn (AgendaKelas $a) => $a->jumlah_jam);

            return [
                'mata_pelajaran_id' => $first->mata_pelajaran_id,
                'mata_pelajaran' => $first->mataPelajaran?->nama ?? '-',
                'jumlah_pertemuan' => $items->count(),
                'jam_terisi' => $jamTerisi,
                'jam_tidak_hadir' => $jamTidakHadir,
                'total_jam' => $items->sum(fn (AgendaKelas $a) => $a->jumlah_jam),
            ];
        })->values();

        // 2. Absensi harian & ketidakhadiran dalam rentang
        $absensiHarian = AbsensiHarian::query()
            ->where('kelas_id', $kelas->id)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->with('ketidakhadiran.siswa')
            ->orderBy('tanggal')
            ->get();

        $absensiByTanggal = $absensiHarian->keyBy(fn (AbsensiHarian $a) => $a->tanggal->toDateString());

        $rekapSiswa = $kelas->anggota->map(function ($anggota) use ($absensiHarian) {
            $siswa = $anggota->siswa;
            $sakit = 0;
            $izin = 0;
            $alfa = 0;
            $harian = [];

            foreach ($absensiHarian as $h) {
                $tgl = $h->tanggal->toDateString();
                if ($h->libur) {
                    $harian[$tgl] = 'L';
                    continue;
                }
                $tidakHadir = $h->ketidakhadiran->firstWhere('siswa_id', $siswa->id);
                if ($tidakHadir) {
                    $kode = strtoupper(substr($tidakHadir->status, 0, 1)); // S, I, A
                    $harian[$tgl] = $kode;
                    if ($tidakHadir->status === 'sakit') {
                        $sakit++;
                    } elseif ($tidakHadir->status === 'izin') {
                        $izin++;
                    } elseif ($tidakHadir->status === 'alfa') {
                        $alfa++;
                    }
                } else {
                    $harian[$tgl] = 'H';
                }
            }

            return [
                'nomor_urut' => $anggota->nomor_urut,
                'siswa_id' => $siswa->id,
                'nis' => $siswa->nis,
                'nama' => $siswa->nama,
                'jabatan' => $anggota->jabatan,
                'sakit' => $sakit,
                'izin' => $izin,
                'alfa' => $alfa,
                'total_tidak_hadir' => $sakit + $izin + $alfa,
                'harian' => $harian,
            ];
        })->values();

        $ringkasan = [
            'jumlah_siswa' => $kelas->anggota->count(),
            'total_sakit' => $rekapSiswa->sum('sakit'),
            'total_izin' => $rekapSiswa->sum('izin'),
            'total_alfa' => $rekapSiswa->sum('alfa'),
            'total_agenda_terisi' => $daftarAgenda->where('status', 'terisi')->count(),
            'total_jam_terisi' => $daftarAgenda->where('status', 'terisi')->sum(fn (AgendaKelas $a) => $a->jumlah_jam),
            'total_agenda_kosong' => $agendaKosong->count(),
            'hari_absensi_tercatat' => $absensiHarian->where('libur', false)->count(),
        ];

        $pemeriksaan = PemeriksaanRekap::query()
            ->where('kelas_id', $kelas->id)
            ->whereDate('periode_mulai', $mulai->toDateString())
            ->with('pemeriksa')
            ->get();

        return [
            'kelas' => $kelas,
            'periode' => [
                'mulai' => $mulai->toDateString(),
                'selesai' => $selesai->toDateString(),
                'label' => $mulai->translatedFormat('F Y') === $selesai->translatedFormat('F Y')
                    ? $mulai->translatedFormat('F Y')
                    : $mulai->translatedFormat('F').' - '.$selesai->translatedFormat('F Y'),
            ],
            'ringkasan' => $ringkasan,
            'rekap_siswa' => $rekapSiswa,
            'analisis_mapel' => $analisisMapel,
            'agenda_kosong' => $agendaKosong,
            'daftar_agenda' => $daftarAgenda,
            'absensi_harian' => $absensiByTanggal,
            'pemeriksaan' => $pemeriksaan,
        ];
    }

    /**
     * Cek apakah hari ini mendekati akhir bulan atau periode audit triwulan (Maret, Juni, Sept, Des).
     *
     * @return array{pengingat_bulanan: bool, pengingat_triwulan: bool, pesan_bulanan: string|null, pesan_triwulan: string|null}
     */
    public function statusPengingat(?CarbonInterface $sekarang = null): array
    {
        $now = $sekarang ? Carbon::instance($sekarang) : now();
        $sisaHariBulan = $now->copy()->endOfMonth()->diffInDays($now, false); // negatif atau 0
        $pengingatBulanan = $now->day >= $now->daysInMonth - 4 || $now->day <= 3;

        $bulanAudit = [3, 6, 9, 12];
        $pengingatTriwulan = in_array($now->month, $bulanAudit, true) && $now->day >= 15;

        return [
            'pengingat_bulanan' => $pengingatBulanan,
            'pengingat_triwulan' => $pengingatTriwulan,
            'pesan_bulanan' => $pengingatBulanan
                ? 'Pengingat Akhir Bulan: Wali kelas harap memeriksa kelengkapan agenda & absensi bulan ini.'
                : null,
            'pesan_triwulan' => $pengingatTriwulan
                ? 'Pengingat Audit Pengawas (3 Bulanan): Pastikan seluruh kolom kosong sudah dilengkapi dan cetak rekap 3 bulan.'
                : null,
        ];
    }
}
