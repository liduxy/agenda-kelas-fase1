<?php

namespace App\Services;

use App\Enums\Peran;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Models\Semester;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImporExcelService
{
    /** @return array{berhasil: int, dilewati: int} */
    public function imporGuru(string $path): array
    {
        $baris = $this->bacaSheet($path);
        $berhasil = 0;
        $dilewati = 0;
        $passwordDefault = Hash::make('password');

        // Header: kode_guru, nip, nama, jenis_kelamin, status_kepegawaian, no_hp, email
        foreach (array_slice($baris, 1) as $row) {
            $nama = trim((string) ($row[2] ?? ''));
            if ($nama === '') {
                $dilewati++;
                continue;
            }
            $kode = trim((string) ($row[0] ?? '')) ?: null;
            $nip = trim((string) ($row[1] ?? '')) ?: null;
            $jk = strtoupper(trim((string) ($row[3] ?? ''))) ?: null;
            $status = trim((string) ($row[4] ?? '')) ?: null;
            $hp = trim((string) ($row[5] ?? '')) ?: null;
            $email = strtolower(trim((string) ($row[6] ?? '')));

            $penggunaId = null;
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $user = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'nama' => $nama,
                        'password' => $passwordDefault,
                        'peran' => Peran::Guru,
                        'no_whatsapp' => $hp,
                        'email_verified_at' => now(),
                        'aktif' => true,
                    ],
                );
                $penggunaId = $user->id;
            }

            Guru::updateOrCreate(
                $kode ? ['kode_guru' => $kode] : ['nama' => $nama],
                [
                    'pengguna_id' => $penggunaId,
                    'nip' => $nip,
                    'nama' => $nama,
                    'jenis_kelamin' => in_array($jk, ['L', 'P'], true) ? $jk : null,
                    'status_kepegawaian' => $status,
                    'no_hp' => $hp,
                ],
            );
            $berhasil++;
        }

        return ['berhasil' => $berhasil, 'dilewati' => $dilewati];
    }

    /** @return array{berhasil: int, dilewati: int} */
    public function imporSiswa(string $path): array
    {
        $baris = $this->bacaSheet($path);
        $berhasil = 0;
        $dilewati = 0;
        $ta = TahunAjaran::aktif();
        $passwordDefault = Hash::make('password');

        // Header: nis, nisn, nama, jenis_kelamin, nama_kelas, jabatan, email
        foreach (array_slice($baris, 1) as $row) {
            $nis = trim((string) ($row[0] ?? ''));
            $nama = trim((string) ($row[2] ?? ''));
            if ($nis === '' || $nama === '') {
                $dilewati++;
                continue;
            }
            $nisn = trim((string) ($row[1] ?? '')) ?: null;
            $jk = strtoupper(trim((string) ($row[3] ?? ''))) ?: null;
            $namaKelas = trim((string) ($row[4] ?? ''));
            $jabatan = strtolower(trim((string) ($row[5] ?? 'anggota')));
            if (! in_array($jabatan, ['anggota', 'ketua_murid', 'sekretaris'], true)) {
                $jabatan = 'anggota';
            }
            $email = strtolower(trim((string) ($row[6] ?? '')));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $email = 'siswa.'.$nis.'@smkn1kawali.sch.id';
            }

            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'nama' => $nama,
                    'password' => $passwordDefault,
                    'peran' => Peran::Siswa,
                    'email_verified_at' => now(),
                    'aktif' => true,
                ],
            );

            $siswa = Siswa::updateOrCreate(
                ['nis' => $nis],
                [
                    'pengguna_id' => $user->id,
                    'nisn' => $nisn,
                    'nama' => $nama,
                    'jenis_kelamin' => in_array($jk, ['L', 'P'], true) ? $jk : null,
                ],
            );

            if ($ta && $namaKelas !== '') {
                $kelas = Kelas::where('tahun_ajaran_id', $ta->id)->where('nama', $namaKelas)->first();
                if ($kelas) {
                    $urut = (int) AnggotaKelas::where('kelas_id', $kelas->id)->max('nomor_urut') + 1;
                    AnggotaKelas::updateOrCreate(
                        ['kelas_id' => $kelas->id, 'siswa_id' => $siswa->id],
                        ['nomor_urut' => $urut, 'jabatan' => $jabatan],
                    );
                }
            }

            $berhasil++;
        }

        return ['berhasil' => $berhasil, 'dilewati' => $dilewati];
    }

    /** @return array{berhasil: int, dilewati: int} */
    public function imporJadwal(string $path): array
    {
        $baris = $this->bacaSheet($path);
        $berhasil = 0;
        $dilewati = 0;
        $semester = Semester::aktif();
        $ta = TahunAjaran::aktif();
        if (! $semester || ! $ta) {
            return ['berhasil' => 0, 'dilewati' => max(0, count($baris) - 1)];
        }

        // Header: nama_kelas, kode_mapel, kode_guru, hari(1-6), pekan(ganjil/genap), jam_ke_mulai, jam_ke_selesai
        foreach (array_slice($baris, 1) as $row) {
            $namaKelas = trim((string) ($row[0] ?? ''));
            $kodeMapel = trim((string) ($row[1] ?? ''));
            $kodeGuru = trim((string) ($row[2] ?? ''));
            $hari = (int) ($row[3] ?? 0);
            $pekan = strtolower(trim((string) ($row[4] ?? '')));
            $jm = (int) ($row[5] ?? 0);
            $js = (int) ($row[6] ?? $jm);

            $kelas = Kelas::where('tahun_ajaran_id', $ta->id)->where('nama', $namaKelas)->first();
            $mapel = MataPelajaran::where('kode', $kodeMapel)->first();
            $guru = $kodeGuru !== '' ? Guru::where('kode_guru', $kodeGuru)->first() : null;

            if (! $kelas || ! $mapel || $hari < 1 || $hari > 6 || ! in_array($pekan, ['ganjil', 'genap'], true) || $jm < 1) {
                $dilewati++;
                continue;
            }

            Jadwal::updateOrCreate(
                [
                    'semester_id' => $semester->id,
                    'kelas_id' => $kelas->id,
                    'hari' => $hari,
                    'pekan' => $pekan,
                    'jam_ke_mulai' => $jm,
                ],
                [
                    'mata_pelajaran_id' => $mapel->id,
                    'guru_id' => $guru?->id,
                    'jam_ke_selesai' => max($jm, $js),
                ],
            );
            $berhasil++;
        }

        return ['berhasil' => $berhasil, 'dilewati' => $dilewati];
    }

    public function unduhTemplateCsv(string $jenis): StreamedResponse
    {
        $templates = [
            'guru' => [
                ['kode_guru', 'nip', 'nama', 'jenis_kelamin', 'status_kepegawaian', 'no_hp', 'email'],
                ['21', '198801012015011001', 'Budi Santoso, S.Pd.', 'L', 'PNS', '081234567890', 'budi@smkn1kawali.sch.id'],
            ],
            'siswa' => [
                ['nis', 'nisn', 'nama', 'jenis_kelamin', 'nama_kelas', 'jabatan', 'email'],
                ['3087175599', '0087175599', 'Asep Kurniawan', 'L', 'XII GIM', 'anggota', 'asep@smkn1kawali.sch.id'],
            ],
            'jadwal' => [
                ['nama_kelas', 'kode_mapel', 'kode_guru', 'hari', 'pekan', 'jam_ke_mulai', 'jam_ke_selesai'],
                ['XII GIM', 'PPLG', '12', '1', 'ganjil', '2', '5'],
            ],
        ];

        $rows = $templates[$jenis] ?? [];

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $r) {
                fputcsv($out, $r);
            }
            fclose($out);
        }, "template_impor_{$jenis}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return list<list<mixed>> */
    private function bacaSheet(string $path): array
    {
        $spreadsheet = IOFactory::load($path);

        return $spreadsheet->getActiveSheet()->toArray();
    }
}
