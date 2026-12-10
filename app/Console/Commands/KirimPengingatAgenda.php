<?php

namespace App\Console\Commands;

use App\Models\AbsensiHarian;
use App\Models\AgendaKelas;
use App\Models\AnggotaKelas;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Notifications\PengingatAgendaNotification;
use App\Services\KalenderPekanService;
use App\Services\RekapKelasService;
use App\Services\WhatsappService;
use Illuminate\Console\Command;

class KirimPengingatAgenda extends Command
{
    protected $signature = 'agenda:kirim-pengingat {--paksa : Kirim termasuk rekap wali kelas meskipun bukan akhir bulan}';

    protected $description = 'Kirim pemberitahuan harian kepada Guru & KM/Sekretaris yang belum mengisi agenda/absensi, serta pengingat akhir bulan/triwulan ke Wali Kelas.';

    public function handle(
        KalenderPekanService $kalender,
        RekapKelasService $rekap,
        WhatsappService $whatsapp,
    ): int {
        $hariIni = now();
        $semester = Semester::aktif();
        $ta = TahunAjaran::aktif();
        if (! $semester || ! $ta) {
            return self::SUCCESS;
        }

        $statusHariIni = $kalender->statusTanggal($hariIni, $semester);
        $terkirimGuru = 0;
        $terkirimPerwakilan = 0;
        $terkirimWali = 0;

        // 1. Pengingat harian untuk GURU MAPEL & KM/SEKRETARIS yang belum mengisi hari ini
        if ($statusHariIni['pekan'] !== 'libur') {
            $jadwalHariIni = Jadwal::query()
                ->where('semester_id', $semester->id)
                ->where('hari', $hariIni->dayOfWeekIso)
                ->where('pekan', $statusHariIni['pekan'])
                ->whereNotNull('guru_id')
                ->with(['kelas', 'mataPelajaran', 'guru.pengguna'])
                ->get()
                ->reject(fn (Jadwal $j) => ($j->kelas?->sedangPklPada($hariIni) ?? false) || ($j->mataPelajaran?->adalahPkl() ?? false));

            $agendaHariIni = AgendaKelas::query()
                ->whereDate('tanggal', $hariIni->toDateString())
                ->whereNotNull('pokok_bahasan')
                ->pluck('jadwal_id')
                ->filter()
                ->all();

            $belumPerGuru = $jadwalHariIni
                ->reject(fn (Jadwal $j) => in_array($j->id, $agendaHariIni, true))
                ->groupBy('guru_id');

            foreach ($belumPerGuru as $slots) {
                /** @var Jadwal $first */
                $first = $slots->first();
                $akun = $first->guru?->pengguna;
                if (! $akun) {
                    continue;
                }
                $rincian = $slots->map(fn (Jadwal $j) => "{$j->kelas?->nama} (Jam {$j->jam_ke_mulai}-{$j->jam_ke_selesai} {$j->mataPelajaran?->nama})")->implode(', ');
                $judul = 'Pengingat: Anda Belum Mengisi Agenda Mengajar Hari Ini';
                $pesan = "Terdapat {$slots->count()} slot mengajar hari ini yang belum diisi agendanya: {$rincian}.";

                $akun->notify(new PengingatAgendaNotification($judul, $pesan, '/agenda-kelas?tanggal='.$hariIni->toDateString()));
                $whatsapp->kirim($akun->no_whatsapp, "*{$judul}*\n{$pesan}");
                $terkirimGuru++;
            }

            $kelasAktifIds = Kelas::where('tahun_ajaran_id', $ta->id)
                ->get()
                ->reject(fn (Kelas $k) => $k->sedangPklPada($hariIni))
                ->pluck('id')
                ->all();

            $kelasSudahAbsen = AbsensiHarian::whereDate('tanggal', $hariIni->toDateString())->pluck('kelas_id')->all();
            $perwakilanBelum = AnggotaKelas::query()
                ->whereIn('kelas_id', $kelasAktifIds)
                ->whereNotIn('kelas_id', $kelasSudahAbsen)
                ->whereIn('jabatan', ['ketua_murid', 'sekretaris'])
                ->with(['kelas', 'siswa.pengguna'])
                ->get();

            foreach ($perwakilanBelum as $p) {
                $akunSiswa = $p->siswa?->pengguna;
                if (! $akunSiswa) {
                    continue;
                }
                $judul = "Pengingat: Absensi Kelas {$p->kelas?->nama} Hari Ini Belum Diinput";
                $pesan = "Mohon segera menginput daftar hadir siswa kelas {$p->kelas?->nama} untuk hari ini ({$hariIni->translatedFormat('l, d F Y')}).";
                $akunSiswa->notify(new PengingatAgendaNotification($judul, $pesan, '/absensi-siswa?tanggal='.$hariIni->toDateString()));
                $whatsapp->kirim($akunSiswa->no_whatsapp, "*{$judul}*\n{$pesan}");
                $terkirimPerwakilan++;
            }
        }

        // 2. Pengingat akhir bulan / audit 3 bulanan untuk WALI KELAS
        $statusRekap = $rekap->statusPengingat($hariIni);
        if ($this->option('paksa') || $statusRekap['pengingat_bulanan'] || $statusRekap['pengingat_triwulan']) {
            $kelasSemua = Kelas::where('tahun_ajaran_id', $ta->id)
                ->whereNotNull('wali_kelas_id')
                ->with('waliKelas.pengguna')
                ->get()
                ->reject(fn (Kelas $k) => $k->sedangPklPada($hariIni));

            foreach ($kelasSemua as $kelas) {
                $pengguna = $kelas->waliKelas?->pengguna;
                if (! $pengguna) {
                    continue;
                }
                $kosong = $kalender->deteksiAgendaKosong($kelas, $hariIni->copy()->startOfMonth(), $hariIni)->count();
                $judul = $statusRekap['pengingat_triwulan']
                    ? "Audit Pengawas 3 Bulanan — Kelas {$kelas->nama}"
                    : "Pemeriksaan Rekap Akhir Bulan — Kelas {$kelas->nama}";
                $pesan = "Mohon periksa kelengkapan Buku Agenda & Daftar Hadir kelas {$kelas->nama}. "
                    .($kosong > 0
                        ? "Terdapat {$kosong} kolom agenda kosong yang belum diisi guru mapel."
                        : 'Seluruh slot agenda bulan ini telah terisi.');

                $pengguna->notify(new PengingatAgendaNotification($judul, $pesan, '/rekap?kelas_id='.$kelas->id));
                $whatsapp->kirim($pengguna->no_whatsapp, "*{$judul}*\n{$pesan}");
                $terkirimWali++;
            }
        }

        $this->info("Pengingat terkirim: {$terkirimGuru} guru, {$terkirimPerwakilan} perwakilan kelas, {$terkirimWali} wali kelas.");

        return self::SUCCESS;
    }
}
