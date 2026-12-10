<?php

use App\Http\Controllers\AbsensiSiswaController;
use App\Http\Controllers\AgendaKelasController;
use App\Http\Controllers\AgendaPerwalianController;
use App\Http\Controllers\AktivitasLoginController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataGuruController;
use App\Http\Controllers\DataKelasController;
use App\Http\Controllers\HomeJadwalController;
use App\Http\Controllers\JadwalGuruController;
use App\Http\Controllers\JadwalKelasController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PengaturanAkademikController;
use App\Http\Controllers\RekapWaliKelasController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeJadwalController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Jadwal Kelas & Jadwal Guru (pekan ganjil / genap)
    Route::get('jadwal-kelas', [JadwalKelasController::class, 'index'])->name('jadwal-kelas.index');
    Route::post('jadwal-kelas', [JadwalKelasController::class, 'store'])->name('jadwal-kelas.store');
    Route::put('jadwal-kelas/{jadwal}', [JadwalKelasController::class, 'update'])->name('jadwal-kelas.update');
    Route::delete('jadwal-kelas/{jadwal}', [JadwalKelasController::class, 'destroy'])->name('jadwal-kelas.destroy');

    Route::get('jadwal-guru', [JadwalGuruController::class, 'index'])->name('jadwal-guru.index');

    // Agenda Mengajar (Guru Pengampu mengisi slot mengajarnya sendiri)
    Route::get('agenda-kelas', [AgendaKelasController::class, 'index'])->name('agenda-kelas.index');
    Route::post('agenda-kelas', [AgendaKelasController::class, 'store'])->name('agenda-kelas.store');
    Route::put('agenda-kelas/{agendaKelas}', [AgendaKelasController::class, 'update'])->name('agenda-kelas.update');
    Route::delete('agenda-kelas/{agendaKelas}', [AgendaKelasController::class, 'destroy'])->name('agenda-kelas.destroy');

    // Mentoring Agenda Kelas Perwalian (Khusus Wali Kelas & Pimpinan/Admin)
    Route::get('agenda-perwalian', [AgendaPerwalianController::class, 'index'])->name('agenda-perwalian.index');
    Route::post('agenda-perwalian/status-kosong', [AgendaPerwalianController::class, 'tandaiStatusKosong'])->name('agenda-perwalian.status-kosong');
    Route::post('agenda-perwalian/{agendaKelas}/catatan', [AgendaPerwalianController::class, 'simpanCatatan'])->name('agenda-perwalian.catatan');
    Route::post('agenda-perwalian/ingatkan-guru', [AgendaPerwalianController::class, 'ingatkanGuru'])->name('agenda-perwalian.ingatkan-guru');

    // Absensi Harian Siswa
    Route::get('absensi-siswa', [AbsensiSiswaController::class, 'index'])->name('absensi-siswa.index');
    Route::post('absensi-siswa/ketidakhadiran', [AbsensiSiswaController::class, 'simpanKetidakhadiran'])->name('absensi-siswa.simpan');
    Route::post('absensi-siswa/status-hari', [AbsensiSiswaController::class, 'simpanStatusHari'])->name('absensi-siswa.status-hari');
    Route::delete('absensi-siswa/ketidakhadiran/{ketidakhadiran}', [AbsensiSiswaController::class, 'hapusKetidakhadiran'])->name('absensi-siswa.hapus');

    // Rekap Wali Kelas & Cetak PDF (1 bulan / 3 bulan)
    Route::get('rekap', [RekapWaliKelasController::class, 'index'])->name('rekap.index');
    Route::post('rekap/periksa', [RekapWaliKelasController::class, 'tandaiDiperiksa'])->name('rekap.periksa');
    Route::get('rekap/cetak-pdf', [RekapWaliKelasController::class, 'cetakPdf'])->name('rekap.cetak-pdf');

    // Data Guru, Data Kelas, & Aktivitas Login (semua role kecuali siswa)
    Route::get('data-guru', [DataGuruController::class, 'index'])->name('data-guru.index');
    Route::post('data-guru', [DataGuruController::class, 'store'])->name('data-guru.store');
    Route::put('data-guru/{guru}', [DataGuruController::class, 'update'])->name('data-guru.update');
    Route::delete('data-guru/{guru}', [DataGuruController::class, 'destroy'])->name('data-guru.destroy');

    Route::get('data-kelas', [DataKelasController::class, 'index'])->name('data-kelas.index');
    Route::post('data-kelas', [DataKelasController::class, 'store'])->name('data-kelas.store');
    Route::get('data-kelas/{kelas}', [DataKelasController::class, 'show'])->name('data-kelas.show');
    Route::put('data-kelas/{kelas}', [DataKelasController::class, 'update'])->name('data-kelas.update');
    Route::delete('data-kelas/{kelas}', [DataKelasController::class, 'destroy'])->name('data-kelas.destroy');
    Route::post('data-kelas/{kelas}/siswa', [DataKelasController::class, 'tambahSiswa'])->name('data-kelas.siswa.store');
    Route::patch('data-kelas/{kelas}/siswa/{anggota}', [DataKelasController::class, 'ubahJabatanSiswa'])->name('data-kelas.siswa.jabatan');
    Route::delete('data-kelas/{kelas}/siswa/{anggota}', [DataKelasController::class, 'hapusSiswa'])->name('data-kelas.siswa.destroy');
    Route::patch('data-kelas/{kelas}/toggle-pkl', [DataKelasController::class, 'togglePkl'])->name('data-kelas.toggle-pkl');

    Route::get('aktivitas-login', [AktivitasLoginController::class, 'index'])->name('aktivitas-login.index');

    // Pengaturan Akademik & Impor Excel (akses penuh)
    Route::get('pengaturan-akademik', [PengaturanAkademikController::class, 'index'])->name('pengaturan-akademik.index');
    Route::post('pengaturan-akademik/semester', [PengaturanAkademikController::class, 'simpanSemester'])->name('pengaturan-akademik.semester');
    Route::post('pengaturan-akademik/kalender-khusus', [PengaturanAkademikController::class, 'tambahKalenderKhusus'])->name('pengaturan-akademik.kalender.store');
    Route::delete('pengaturan-akademik/kalender-khusus/{kalenderKhusus}', [PengaturanAkademikController::class, 'hapusKalenderKhusus'])->name('pengaturan-akademik.kalender.destroy');
    Route::post('pengaturan-akademik/mapel', [PengaturanAkademikController::class, 'tambahMapel'])->name('pengaturan-akademik.mapel.store');
    Route::delete('pengaturan-akademik/mapel/{mataPelajaran}', [PengaturanAkademikController::class, 'hapusMapel'])->name('pengaturan-akademik.mapel.destroy');
    Route::post('pengaturan-akademik/pengguna', [PengaturanAkademikController::class, 'tambahPengguna'])->name('pengaturan-akademik.pengguna.store');
    Route::post('pengaturan-akademik/impor', [PengaturanAkademikController::class, 'imporExcel'])->name('pengaturan-akademik.impor');
    Route::get('pengaturan-akademik/template/{jenis}', [PengaturanAkademikController::class, 'unduhTemplate'])->name('pengaturan-akademik.template');
    Route::post('pengaturan-akademik/sistem', [PengaturanAkademikController::class, 'simpanPengaturanSistem'])->name('pengaturan-akademik.sistem');

    // Notifikasi
    Route::get('notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::post('notifikasi/{id}/dibaca', [NotifikasiController::class, 'tandaiDibaca'])->name('notifikasi.dibaca');
    Route::post('notifikasi/dibaca-semua', [NotifikasiController::class, 'tandaiSemuaDibaca'])->name('notifikasi.dibaca-semua');

    // Chatbot (halaman penuh + endpoint JSON untuk widget kanan-bawah)
    Route::get('chatbot', [ChatbotController::class, 'index'])->name('chatbot.index');
    Route::get('chatbot/riwayat', [ChatbotController::class, 'riwayat'])->name('chatbot.riwayat');
    Route::post('chatbot/kirim', [ChatbotController::class, 'kirim'])->name('chatbot.kirim');
    Route::delete('chatbot/riwayat', [ChatbotController::class, 'bersihkan'])->name('chatbot.bersihkan');
});

require __DIR__.'/settings.php';
