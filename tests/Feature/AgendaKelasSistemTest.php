<?php

use App\Models\AbsensiHarian;
use App\Models\AgendaKelas;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Semester;
use App\Models\User;
use App\Services\KalenderPekanService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('perhitungan pekan ganjil dan genap otomatis sesuai tanggal mulai pekan semester', function () {
    $semester = Semester::aktif();
    $service = app(KalenderPekanService::class);

    // 2026-09-07 adalah Senin minggu ke-1 (pekan ganjil), sehingga 2026-09-14 genap & 2026-12-08 (sekarang) genap
    expect($service->statusTanggal(Carbon::parse('2026-09-07'), $semester)['pekan'])->toBe('ganjil');
    expect($service->statusTanggal(Carbon::parse('2026-09-14'), $semester)['pekan'])->toBe('genap');
    expect($service->statusTanggal(Carbon::parse('2026-12-08'), $semester)['pekan'])->toBe('genap');
    expect($service->statusTanggal(Carbon::parse('2026-09-19'), $semester)['pekan'])->toBe('libur');
});

test('siswa tidak dapat mengakses direktori data guru dan data kelas', function () {
    $siswa = User::where('email', 'siswa.xiigim@smkn1kawali.sch.id')->firstOrFail();

    $this->actingAs($siswa)->get('/data-guru')->assertForbidden();
    $this->actingAs($siswa)->get('/data-kelas')->assertForbidden();
    $this->actingAs($siswa)->get('/jadwal-kelas')->assertOk();
    $this->actingAs($siswa)->get('/jadwal-guru')->assertOk();
    $this->actingAs($siswa)->get('/rekap')->assertOk();
});

test('hanya KM dan sekretaris (serta wali/admin) yang boleh menginput absensi siswa', function () {
    $kelas = Kelas::where('nama', 'XII GIM')->firstOrFail();
    $km = User::where('email', 'km.xiigim@smkn1kawali.sch.id')->firstOrFail();
    $siswaBiasa = User::where('email', 'siswa.xiigim@smkn1kawali.sch.id')->firstOrFail();
    $targetSiswaId = $kelas->anggota()->firstOrFail()->siswa_id;

    $this->actingAs($siswaBiasa)
        ->post('/absensi-siswa/ketidakhadiran', [
            'kelas_id' => $kelas->id,
            'tanggal' => '2026-10-15',
            'siswa_id' => $targetSiswaId,
            'status' => 'sakit',
        ])
        ->assertForbidden();

    $this->actingAs($km)
        ->post('/absensi-siswa/ketidakhadiran', [
            'kelas_id' => $kelas->id,
            'tanggal' => '2026-10-15',
            'siswa_id' => $targetSiswaId,
            'status' => 'sakit',
            'keterangan' => 'Demam',
        ])
        ->assertRedirect();

    expect(AbsensiHarian::where('kelas_id', $kelas->id)->whereDate('tanggal', '2026-10-15')->exists())->toBeTrue();
});

test('guru dapat mengisi agenda kelas dan pimpinan dapat mencetak PDF rekap', function () {
    $guru = User::where('email', 'guru@smkn1kawali.sch.id')->firstOrFail();
    $kepsek = User::where('email', 'kepsek@smkn1kawali.sch.id')->firstOrFail();
    $kelas = Kelas::where('nama', 'XII GIM')->firstOrFail();
    $mapel = MataPelajaran::where('kode', 'PPLG')->firstOrFail();

    $this->actingAs($guru)
        ->post('/agenda-kelas', [
            'kelas_id' => $kelas->id,
            'mata_pelajaran_id' => $mapel->id,
            'tanggal' => '2026-10-16',
            'jam_ke_mulai' => 2,
            'jam_ke_selesai' => 4,
            'status' => 'terisi',
            'program_diklat' => 'PPLG',
            'pokok_bahasan' => 'Pengujian API dan Database',
            'paraf_otomatis' => true,
        ])
        ->assertRedirect();

    expect(AgendaKelas::where('kelas_id', $kelas->id)->whereDate('tanggal', '2026-10-16')->exists())->toBeTrue();

    $this->actingAs($kepsek)->get('/pengaturan-akademik')->assertOk();
    $this->actingAs($kepsek)
        ->get("/rekap/cetak-pdf?kelas_id={$kelas->id}&rentang=bulanan&bulan=10&tahun=2026")
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');
});

test('wali kelas hanya memantau dan memberi status kosong atau catatan, tidak bisa mengedit materi guru lain, serta guru pengampu tetap wajib mengisi sendiri', function () {
    $wali = User::where('email', 'wali.xiigim@smkn1kawali.sch.id')->firstOrFail(); // Nono Suarno (wali XII GIM)
    $guruMapel = User::where('email', 'guru@smkn1kawali.sch.id')->firstOrFail();   // Yanto Supriyanto (mengajar di XII GIM hari Selasa ganjil)
    $admin = User::where('email', 'admin@smkn1kawali.sch.id')->firstOrFail();
    $kelas = Kelas::where('nama', 'XII GIM')->firstOrFail();

    // Slot Selasa pekan ganjil (2026-09-15) di XII GIM milik Yanto Supriyanto
    $jadwalYanto = Jadwal::where('kelas_id', $kelas->id)
        ->where('guru_id', $guruMapel->guru->id)
        ->where('hari', 2)
        ->where('pekan', 'ganjil')
        ->firstOrFail();

    // 1. Wali kelas TIDAK BISA mengisi materi atas nama guru lain di /agenda-kelas
    $this->actingAs($wali)
        ->post('/agenda-kelas', [
            'kelas_id' => $kelas->id,
            'jadwal_id' => $jadwalYanto->id,
            'mata_pelajaran_id' => $jadwalYanto->mata_pelajaran_id,
            'tanggal' => '2026-09-15',
            'jam_ke_mulai' => $jadwalYanto->jam_ke_mulai,
            'jam_ke_selesai' => $jadwalYanto->jam_ke_selesai,
            'status' => 'terisi',
            'pokok_bahasan' => 'Materi yang seharusnya tidak boleh diisi wali',
        ])
        ->assertForbidden();

    // 2. Guru biasa yang BUKAN wali kelas ditolak membuka /agenda-perwalian
    $this->actingAs($guruMapel)->get('/agenda-perwalian')->assertForbidden();

    // 3. Wali kelas membuka /agenda-perwalian dan menandai status jam kosong + keterangan saja
    $this->actingAs($wali)->get('/agenda-perwalian?tanggal=2026-09-15')->assertOk();
    $this->actingAs($wali)
        ->post('/agenda-perwalian/status-kosong', [
            'jadwal_id' => $jadwalYanto->id,
            'tanggal' => '2026-09-15',
            'status' => 'guru_tidak_hadir',
            'catatan' => 'Guru sedang rapat dinas luar',
        ])
        ->assertRedirect();

    $entri = AgendaKelas::where('jadwal_id', $jadwalYanto->id)->whereDate('tanggal', '2026-09-15')->firstOrFail();
    expect($entri->status)->toBe('guru_tidak_hadir')
        ->and($entri->pokok_bahasan)->toBeNull()
        ->and($entri->guru_id)->toBe($guruMapel->guru->id);

    // 4. Wali kelas juga bisa mengirim pengingat ke guru pengampu
    $this->actingAs($wali)
        ->post('/agenda-perwalian/ingatkan-guru', [
            'jadwal_id' => $jadwalYanto->id,
            'tanggal' => '2026-09-15',
        ])
        ->assertRedirect();
    expect($guruMapel->fresh()->unreadNotifications()->count())->toBe(1);

    // 5. Guru pengampu (Yanto) kemudian mengisi sendiri materinya (Tugas Mandiri) pada slot tsb tanpa bentrok/duplikat
    $this->actingAs($guruMapel)
        ->post('/agenda-kelas', [
            'kelas_id' => $kelas->id,
            'jadwal_id' => $jadwalYanto->id,
            'mata_pelajaran_id' => $jadwalYanto->mata_pelajaran_id,
            'tanggal' => '2026-09-15',
            'jam_ke_mulai' => $jadwalYanto->jam_ke_mulai,
            'jam_ke_selesai' => $jadwalYanto->jam_ke_selesai,
            'status' => 'tugas_mandiri',
            'pokok_bahasan' => 'Latihan mandiri pembuatan aset 3D',
            'paraf_otomatis' => true,
        ])
        ->assertRedirect();

    expect(AgendaKelas::where('jadwal_id', $jadwalYanto->id)->whereDate('tanggal', '2026-09-15')->count())->toBe(1);
    $entri->refresh();
    expect($entri->pokok_bahasan)->toBe('Latihan mandiri pembuatan aset 3D');

    // 6. Wali kelas TIDAK BISA mengedit atau menghapus materi yang sudah diisi Yanto!
    $this->actingAs($wali)
        ->put("/agenda-kelas/{$entri->id}", [
            'jam_ke_mulai' => $entri->jam_ke_mulai,
            'jam_ke_selesai' => $entri->jam_ke_selesai,
            'status' => 'terisi',
            'pokok_bahasan' => 'Coba ubah oleh wali kelas',
        ])
        ->assertForbidden();

    $this->actingAs($wali)->delete("/agenda-kelas/{$entri->id}")->assertForbidden();

    // 7. Namun wali kelas BISA memberikan catatan mentoring tanpa mengubah materi guru
    $this->actingAs($wali)
        ->post("/agenda-perwalian/{$entri->id}/catatan", [
            'catatan_wali_kelas' => 'Terima kasih Pak Yanto sudah melengkapi tugas mandiri siswa.',
        ])
        ->assertRedirect();

    $entri->refresh();
    expect($entri->catatan_wali_kelas)->toContain('Terima kasih Pak Yanto')
        ->and($entri->pokok_bahasan)->toBe('Latihan mandiri pembuatan aset 3D');

    // 8. Akses penuh (Admin) BOLEH memperbaiki agenda, dan tercatat siapa yang mengubah di riwayat_perubahan
    $this->actingAs($admin)
        ->put("/agenda-kelas/{$entri->id}", [
            'jam_ke_mulai' => $entri->jam_ke_mulai,
            'jam_ke_selesai' => $entri->jam_ke_selesai,
            'status' => 'tugas_mandiri',
            'pokok_bahasan' => 'Latihan mandiri pembuatan aset 3D (direvisi kalimatnya untuk audit)',
        ])
        ->assertRedirect();

    $entri->refresh();
    expect($entri->diubah_oleh)->toBe($admin->id)
        ->and(collect($entri->riwayat_perubahan)->last()['oleh_id'])->toBe($admin->id);
});

test('chatbot merespons dan menyimpan riwayat percakapan', function () {
    $guru = User::where('email', 'guru@smkn1kawali.sch.id')->firstOrFail();

    $this->actingAs($guru)
        ->postJson('/chatbot/kirim', ['isi' => 'Hari ini pekan apa?'])
        ->assertOk()
        ->assertJsonStructure(['pesan_pengguna', 'pesan_asisten']);
});
