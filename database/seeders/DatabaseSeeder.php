<?php

namespace Database\Seeders;

use App\Enums\Peran;
use App\Models\AbsensiHarian;
use App\Models\AgendaKelas;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\JamPelajaran;
use App\Models\Kelas;
use App\Models\KetidakhadiranSiswa;
use App\Models\KonsentrasiKeahlian;
use App\Models\MataPelajaran;
use App\Models\ProgramKeahlian;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Tahun Ajaran & Semester 2026/2027 (sesuai REV1_WAKTU PBM)
        $ta = TahunAjaran::updateOrCreate(['nama' => '2026/2027'], ['aktif' => true]);

        $semesterGanjil = Semester::updateOrCreate(
            ['tahun_ajaran_id' => $ta->id, 'jenis' => 'ganjil'],
            [
                'tanggal_mulai' => '2026-07-13',
                'tanggal_selesai' => '2026-12-18',
                'tanggal_mulai_pekan' => '2026-09-07',
                'aktif' => true,
            ],
        );

        Semester::updateOrCreate(
            ['tahun_ajaran_id' => $ta->id, 'jenis' => 'genap'],
            [
                'tanggal_mulai' => '2027-01-04',
                'tanggal_selesai' => '2027-06-18',
                'tanggal_mulai_pekan' => '2027-01-04',
                'aktif' => false,
            ],
        );

        // 2. Program Keahlian SMKN 1 Kawali (7 Program Keahlian + Konsentrasi)
        $daftarProgram = [
            ['kode' => 'TO', 'nama' => 'Teknik Otomotif', 'konsentrasi' => [
                ['kode' => 'TKRO', 'nama' => 'Teknik Kendaraan Ringan Otomotif'],
                ['kode' => 'TBSM', 'nama' => 'Teknik dan Bisnis Sepeda Motor'],
            ]],
            ['kode' => 'TJKT', 'nama' => 'Teknik Jaringan Komputer dan Telekomunikasi', 'konsentrasi' => [
                ['kode' => 'TKJ', 'nama' => 'Teknik Komputer dan Jaringan'],
            ]],
            ['kode' => 'PPLG', 'nama' => 'Pengembangan Perangkat Lunak dan Gim', 'konsentrasi' => [
                ['kode' => 'RPL', 'nama' => 'Rekayasa Perangkat Lunak'],
                ['kode' => 'GIM', 'nama' => 'Pengembangan Gim'],
            ]],
            ['kode' => 'MPLB', 'nama' => 'Manajemen Perkantoran dan Layanan Bisnis', 'konsentrasi' => []],
            ['kode' => 'AKL', 'nama' => 'Akuntansi dan Keuangan Lembaga', 'konsentrasi' => []],
            ['kode' => 'DPIB', 'nama' => 'Desain Pemodelan dan Informasi Bangunan', 'konsentrasi' => []],
            ['kode' => 'SP', 'nama' => 'Seni Pertunjukan', 'konsentrasi' => []],
        ];

        $programMap = [];
        $konsentrasiMap = [];
        foreach ($daftarProgram as $p) {
            $prog = ProgramKeahlian::updateOrCreate(['kode' => $p['kode']], ['nama' => $p['nama']]);
            $programMap[$p['kode']] = $prog;
            foreach ($p['konsentrasi'] as $k) {
                $kons = KonsentrasiKeahlian::updateOrCreate(
                    ['kode' => $k['kode']],
                    ['program_keahlian_id' => $prog->id, 'nama' => $k['nama']],
                );
                $konsentrasiMap[$k['kode']] = $kons;
            }
        }

        // 3. Jam Pelajaran resmi SMKN 1 Kawali (REV1_WAKTU PBM SMT GANJIL TA. 2026/2027)
        $jamSenin = [
            [1, '06:30', '07:15', 'Upacara Bendera'],
            [2, '07:15', '07:55', null],
            [3, '07:55', '08:35', null],
            [4, '08:35', '09:15', null],
            [5, '10:00', '10:40', null],
            [6, '10:40', '11:20', null],
            [7, '11:20', '12:00', null],
            [8, '12:45', '13:20', null],
            [9, '13:20', '13:55', null],
            [10, '13:55', '14:30', null],
            [11, '14:30', '15:05', null],
        ];
        $jamSelKam = [
            [1, '06:30', '07:00', 'Pembiasaan Positif'],
            [2, '07:00', '07:40', null],
            [3, '07:40', '08:20', null],
            [4, '08:20', '09:00', null],
            [5, '09:45', '10:25', null],
            [6, '10:25', '11:05', null],
            [7, '11:05', '11:45', null],
            [8, '12:45', '13:20', null],
            [9, '13:20', '13:55', null],
            [10, '13:55', '14:30', null],
            [11, '14:30', '15:05', null],
        ];
        $jamJumat = [
            [1, '06:30', '07:00', 'Pembiasaan Positif (Keagamaan / Tadarus)'],
            [2, '07:00', '07:40', null],
            [3, '07:40', '08:20', null],
            [4, '08:20', '09:00', null],
            [5, '09:45', '10:25', null],
            [6, '10:25', '11:05', null],
            [7, '11:05', '11:45', null],
            [8, '13:00', '13:35', null],
            [9, '13:35', '14:10', null],
            [10, '14:10', '14:45', null],
        ];

        $jadwalJam = [
            1 => $jamSenin,
            2 => $jamSelKam,
            3 => $jamSelKam,
            4 => $jamSelKam,
            5 => $jamJumat,
        ];
        foreach ($jadwalJam as $hari => $baris) {
            foreach ($baris as [$jamKe, $mulai, $selesai, $ket]) {
                JamPelajaran::updateOrCreate(
                    ['hari' => $hari, 'jam_ke' => $jamKe],
                    ['waktu_mulai' => $mulai, 'waktu_selesai' => $selesai, 'keterangan' => $ket],
                );
            }
        }

        // 4. Akun Inti (Developer, Admin TU, Pimpinan)
        User::updateOrCreate(['email' => 'developer@smkn1kawali.sch.id'], [
            'nama' => 'Master Developer',
            'password' => $password,
            'peran' => Peran::Developer,
            'jabatan' => 'Pengembang Sistem',
            'email_verified_at' => now(),
            'aktif' => true,
        ]);

        User::updateOrCreate(['email' => 'admin@smkn1kawali.sch.id'], [
            'nama' => 'Admin Tata Usaha',
            'password' => $password,
            'peran' => Peran::Admin,
            'jabatan' => 'Staf Tata Usaha',
            'email_verified_at' => now(),
            'aktif' => true,
        ]);

        User::updateOrCreate(['email' => 'kepsek@smkn1kawali.sch.id'], [
            'nama' => 'Dede Fajriadi, S.Pd., M.Pd.',
            'password' => $password,
            'peran' => Peran::Pimpinan,
            'jabatan' => 'Kepala Sekolah',
            'email_verified_at' => now(),
            'aktif' => true,
        ]);

        $akunWakasek = User::updateOrCreate(['email' => 'wakasek@smkn1kawali.sch.id'], [
            'nama' => 'Angga Sucia Umbara, S.Pd.',
            'password' => $password,
            'peran' => Peran::Pimpinan,
            'jabatan' => 'Wakasek Bidang Kurikulum',
            'email_verified_at' => now(),
            'aktif' => true,
        ]);

        // 5. Data Guru (beberapa menjadi wali kelas, beberapa tidak)
        $guruWakasek = Guru::updateOrCreate(['kode_guru' => '11'], [
            'pengguna_id' => $akunWakasek->id,
            'nip' => '198601032011011003',
            'nama' => 'Angga Sucia Umbara, S.Pd.',
            'jenis_kelamin' => 'L',
            'status_kepegawaian' => 'PNS',
        ]);

        $akunWali = User::updateOrCreate(['email' => 'wali.xiigim@smkn1kawali.sch.id'], [
            'nama' => 'Nono Suarno, S.ST.',
            'password' => $password,
            'peran' => Peran::Guru,
            'jabatan' => 'Guru PPLG',
            'email_verified_at' => now(),
            'aktif' => true,
        ]);
        $guruWali = Guru::updateOrCreate(['kode_guru' => '12'], [
            'pengguna_id' => $akunWali->id,
            'nip' => '198505122010011004',
            'nama' => 'Nono Suarno, S.ST.',
            'jenis_kelamin' => 'L',
            'status_kepegawaian' => 'PNS',
        ]);

        $akunGuruBiasa = User::updateOrCreate(['email' => 'guru@smkn1kawali.sch.id'], [
            'nama' => 'Yanto Supriyanto, S.Kom.',
            'password' => $password,
            'peran' => Peran::Guru,
            'jabatan' => 'Guru Produktif PPLG',
            'email_verified_at' => now(),
            'aktif' => true,
        ]);
        $guruBiasa = Guru::updateOrCreate(['kode_guru' => '10'], [
            'pengguna_id' => $akunGuruBiasa->id,
            'nip' => '198908202019031002',
            'nama' => 'Yanto Supriyanto, S.Kom.',
            'jenis_kelamin' => 'L',
            'status_kepegawaian' => 'PPPK',
        ]);

        // 6. Kelas Contoh (PPLG dengan konsentrasi RPL & GIM, dll.)
        $kelasXiiGim = Kelas::updateOrCreate(
            ['tahun_ajaran_id' => $ta->id, 'nama' => 'XII GIM'],
            [
                'program_keahlian_id' => $programMap['PPLG']->id,
                'konsentrasi_keahlian_id' => $konsentrasiMap['GIM']->id,
                'tingkat' => 'XII',
                'wali_kelas_id' => $guruWali->id,
            ],
        );

        $kelasXRpl1 = Kelas::updateOrCreate(
            ['tahun_ajaran_id' => $ta->id, 'nama' => 'X RPL 1'],
            [
                'program_keahlian_id' => $programMap['PPLG']->id,
                'konsentrasi_keahlian_id' => $konsentrasiMap['RPL']->id,
                'tingkat' => 'X',
                'wali_kelas_id' => null,
            ],
        );

        $kelasXRpl2 = Kelas::updateOrCreate(
            ['tahun_ajaran_id' => $ta->id, 'nama' => 'X RPL 2'],
            [
                'program_keahlian_id' => $programMap['PPLG']->id,
                'konsentrasi_keahlian_id' => $konsentrasiMap['RPL']->id,
                'tingkat' => 'X',
                'wali_kelas_id' => null,
            ],
        );

        Kelas::updateOrCreate(
            ['tahun_ajaran_id' => $ta->id, 'nama' => 'X GIM 1'],
            [
                'program_keahlian_id' => $programMap['PPLG']->id,
                'konsentrasi_keahlian_id' => $konsentrasiMap['GIM']->id,
                'tingkat' => 'X',
                'wali_kelas_id' => null,
            ],
        );

        // 7. Siswa Contoh XII GIM (termasuk KM, Sekretaris, & siswa biasa read-only)
        $daftarSiswa = [
            ['nis' => '3087175548', 'nama' => 'ADE ANGGA PURNAMA', 'jk' => 'L', 'email' => 'km.xiigim@smkn1kawali.sch.id', 'jabatan' => 'ketua_murid'],
            ['nis' => '3085572825', 'nama' => 'ADE RAFI RAMDANI', 'jk' => 'L', 'email' => 'sekretaris.xiigim@smkn1kawali.sch.id', 'jabatan' => 'sekretaris'],
            ['nis' => '0088877830', 'nama' => 'ADI ABDULLOH', 'jk' => 'L', 'email' => 'siswa.xiigim@smkn1kawali.sch.id', 'jabatan' => 'anggota'],
            ['nis' => '0084336586', 'nama' => 'REVA SILVIRA', 'jk' => 'P', 'email' => 'reva.xiigim@smkn1kawali.sch.id', 'jabatan' => 'anggota'],
            ['nis' => '0083711992', 'nama' => 'MUHAMMAD FAIZ NURUL IMAN', 'jk' => 'L', 'email' => 'faiz.xiigim@smkn1kawali.sch.id', 'jabatan' => 'anggota'],
            ['nis' => '0082323529', 'nama' => 'ZIDANE FATRIA SUKMA BUANA', 'jk' => 'L', 'email' => 'zidane.xiigim@smkn1kawali.sch.id', 'jabatan' => 'anggota'],
        ];

        $siswaModels = [];
        foreach ($daftarSiswa as $idx => $s) {
            $akun = User::updateOrCreate(['email' => $s['email']], [
                'nama' => $s['nama'],
                'password' => $password,
                'peran' => Peran::Siswa,
                'email_verified_at' => now(),
                'aktif' => true,
            ]);
            $siswa = Siswa::updateOrCreate(['nis' => $s['nis']], [
                'pengguna_id' => $akun->id,
                'nama' => $s['nama'],
                'jenis_kelamin' => $s['jk'],
            ]);
            AnggotaKelas::updateOrCreate(
                ['kelas_id' => $kelasXiiGim->id, 'siswa_id' => $siswa->id],
                ['nomor_urut' => $idx + 1, 'jabatan' => $s['jabatan']],
            );
            $siswaModels[] = $siswa;
        }

        // 8. Mata Pelajaran & Jadwal Pekan Ganjil + Genap
        $mapelPplg = MataPelajaran::updateOrCreate(['kode' => 'PPLG'], ['nama' => 'Pengembangan Perangkat Lunak dan Gim', 'kelompok' => 'Kejuruan']);
        $mapelDdpk = MataPelajaran::updateOrCreate(['kode' => 'DDPK'], ['nama' => 'Dasar-Dasar Program Keahlian', 'kelompok' => 'Kejuruan']);
        $mapelMtk = MataPelajaran::updateOrCreate(['kode' => 'MTK'], ['nama' => 'Matematika', 'kelompok' => 'Umum']);
        $mapelPai = MataPelajaran::updateOrCreate(['kode' => 'PAI'], ['nama' => 'Pendidikan Agama Islam dan Budi Pekerti', 'kelompok' => 'Umum']);

        $jadwalContoh = [
            // XII GIM - Pekan Ganjil
            [$kelasXiiGim->id, $mapelPplg->id, $guruWali->id, 1, 'ganjil', 2, 5],
            [$kelasXiiGim->id, $mapelMtk->id, $guruWakasek->id, 1, 'ganjil', 6, 8],
            [$kelasXiiGim->id, $mapelPplg->id, $guruBiasa->id, 2, 'ganjil', 2, 7],
            [$kelasXiiGim->id, $mapelPai->id, $guruWali->id, 3, 'ganjil', 2, 4],
            // XII GIM - Pekan Genap (beda mapel di hari Senin/Selasa)
            [$kelasXiiGim->id, $mapelMtk->id, $guruWakasek->id, 1, 'genap', 2, 5],
            [$kelasXiiGim->id, $mapelPplg->id, $guruBiasa->id, 2, 'genap', 2, 6],
            // X RPL 1 & X RPL 2 - DDPK (contoh kasus chatbot multi-kelas)
            [$kelasXRpl1->id, $mapelDdpk->id, $guruBiasa->id, 1, 'ganjil', 2, 5],
            [$kelasXRpl2->id, $mapelDdpk->id, $guruBiasa->id, 1, 'ganjil', 6, 9],
        ];

        $jadwalPertama = null;
        foreach ($jadwalContoh as [$kId, $mId, $gId, $hari, $pekan, $jm, $js]) {
            $j = Jadwal::updateOrCreate(
                [
                    'semester_id' => $semesterGanjil->id,
                    'kelas_id' => $kId,
                    'hari' => $hari,
                    'pekan' => $pekan,
                    'jam_ke_mulai' => $jm,
                ],
                [
                    'mata_pelajaran_id' => $mId,
                    'guru_id' => $gId,
                    'jam_ke_selesai' => $js,
                ],
            );
            $jadwalPertama ??= $j;
        }

        // 9. Agenda & Absensi Contoh agar halaman Rekap & Dashboard langsung terisi
        $tanggalContoh = now()->isWeekday() ? now()->toDateString() : now()->previousWeekday()->toDateString();

        AgendaKelas::updateOrCreate(
            ['kelas_id' => $kelasXiiGim->id, 'tanggal' => $tanggalContoh, 'jam_ke_mulai' => 2],
            [
                'jadwal_id' => $jadwalPertama?->id,
                'mata_pelajaran_id' => $mapelPplg->id,
                'guru_id' => $guruWali->id,
                'jam_ke_selesai' => 5,
                'status' => 'terisi',
                'program_diklat' => 'PPLG - Pengembangan Gim 3D',
                'pokok_bahasan' => 'Implementasi mekanik karakter dan deteksi tabrakan (collision)',
                'jenis_tugas' => 'individu',
                'tugas' => 'Membuat skrip pergerakan karakter dasar pada Unity',
                'diparaf_pada' => now(),
                'diisi_oleh' => $akunWali->id,
            ],
        );

        $absen = AbsensiHarian::updateOrCreate(
            ['kelas_id' => $kelasXiiGim->id, 'tanggal' => $tanggalContoh],
            ['libur' => false, 'diisi_oleh' => $siswaModels[0]->pengguna_id],
        );

        if (isset($siswaModels[3], $siswaModels[4])) {
            KetidakhadiranSiswa::updateOrCreate(
                ['absensi_harian_id' => $absen->id, 'siswa_id' => $siswaModels[3]->id],
                ['status' => 'sakit', 'keterangan' => 'Surat keterangan dokter'],
            );
            KetidakhadiranSiswa::updateOrCreate(
                ['absensi_harian_id' => $absen->id, 'siswa_id' => $siswaModels[4]->id],
                ['status' => 'izin', 'keterangan' => 'Acara keluarga'],
            );
        }
    }
}
