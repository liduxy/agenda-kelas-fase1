<?php

namespace App\Console\Commands;

use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Notifications\PengingatAgendaNotification;
use App\Services\KalenderPekanService;
use App\Services\RekapKelasService;
use App\Services\WhatsappService;
use Illuminate\Console\Command;

class KirimPengingatAgenda extends Command
{
    protected $signature = 'agenda:kirim-pengingat {--paksa : Kirim meskipun bukan akhir bulan}';

    protected $description = 'Kirim notifikasi akhir bulan, audit 3 bulanan, dan peringatan kolom kosong ke wali kelas.';

    public function handle(
        KalenderPekanService $kalender,
        RekapKelasService $rekap,
        WhatsappService $whatsapp,
    ): int {
        $status = $rekap->statusPengingat();
        $paksa = (bool) $this->option('paksa');

        if (! $paksa && ! $status['pengingat_bulanan'] && ! $status['pengingat_triwulan']) {
            $this->info('Belum masuk jadwal pengingat akhir bulan atau audit 3 bulanan.');

            return self::SUCCESS;
        }

        $ta = TahunAjaran::aktif();
        if (! $ta) {
            return self::SUCCESS;
        }

        $kelasSemua = Kelas::where('tahun_ajaran_id', $ta->id)
            ->whereNotNull('wali_kelas_id')
            ->with('waliKelas.pengguna')
            ->get();

        $terkirim = 0;
        foreach ($kelasSemua as $kelas) {
            $pengguna = $kelas->waliKelas?->pengguna;
            if (! $pengguna) {
                continue;
            }

            $kosong = $kalender->deteksiAgendaKosong($kelas, now()->startOfMonth(), now())->count();
            $judul = $status['pengingat_triwulan']
                ? "Audit Pengawas 3 Bulanan — Kelas {$kelas->nama}"
                : "Pemeriksaan Rekap Akhir Bulan — Kelas {$kelas->nama}";

            $pesan = "Mohon periksa kelengkapan Buku Agenda & Daftar Hadir kelas {$kelas->nama}. "
                .($kosong > 0
                    ? "Terdapat {$kosong} kolom agenda kosong yang wajib dilengkapi sebelum dicetak."
                    : 'Seluruh slot agenda bulan ini telah terisi.');

            $pengguna->notify(new PengingatAgendaNotification($judul, $pesan, '/rekap?kelas_id='.$kelas->id));
            $whatsapp->kirim($pengguna->no_whatsapp, "*{$judul}*\n{$pesan}");
            $terkirim++;
        }

        $this->info("Pengingat berhasil dikirim ke {$terkirim} wali kelas.");

        return self::SUCCESS;
    }
}
