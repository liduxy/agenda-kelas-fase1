<?php

namespace App\Console\Commands;

use App\Enums\Peran;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\MataPelajaran;
use App\Models\ProgramKeahlian;
use App\Models\Semester;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImporDataDrive extends Command
{
    protected $signature = 'agenda:impor-drive {--file=storage/app/jadwal_drive/hasil_ekstrak_v17.json}';

    protected $description = 'Impor data guru, kelas, wali kelas, mata pelajaran, dan jadwal Pekan Ganjil & Genap dari hasil ekstraksi Google Drive.';

    public function handle(): int
    {
        $path = base_path((string) $this->option('file'));
        if (! is_file($path)) {
            $this->error("Berkas tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data)) {
            $this->error('Format JSON tidak valid.');

            return self::FAILURE;
        }

        $ta = TahunAjaran::aktif();
        $semester = Semester::aktif();
        if (! $ta || ! $semester) {
            $this->error('Tahun ajaran atau semester aktif belum ada.');

            return self::FAILURE;
        }

        $programByKode = ProgramKeahlian::all()->keyBy('kode');
        $konsByKode = KonsentrasiKeahlian::all()->keyBy('kode');
        $passwordDefault = Hash::make('password');

        DB::transaction(function () use ($data, $ta, $semester, $programByKode, $konsByKode, $passwordDefault) {
            // 1. Impor semua Guru (+ akun login jika belum ada)
            $guruByNorm = [];
            foreach (Guru::all() as $existing) {
                $guruByNorm[$this->norm($existing->nama)] = $existing;
            }

            foreach ($data['guru'] ?? [] as $g) {
                $nama = trim((string) ($g['nama'] ?? ''));
                if ($nama === '') {
                    continue;
                }
                $kode = $g['kode_guru'] ? (string) $g['kode_guru'] : null;
                $norm = $this->norm($nama);

                $guru = ($kode ? Guru::where('kode_guru', $kode)->first() : null)
                    ?? ($guruByNorm[$norm] ?? null);

                if (! $guru) {
                    $slug = Str::slug(Str::before($nama, ','), '.');
                    $email = ($kode ? "guru.{$kode}." : 'guru.').Str::limit($slug, 30, '').'@smkn1kawali.sch.id';
                    $user = User::firstOrCreate(
                        ['email' => $email],
                        [
                            'nama' => $nama,
                            'password' => $passwordDefault,
                            'peran' => Peran::Guru,
                            'jabatan' => 'Guru',
                            'email_verified_at' => now(),
                            'aktif' => true,
                        ],
                    );

                    $guru = Guru::create([
                        'pengguna_id' => $user->id,
                        'kode_guru' => $kode,
                        'nama' => $nama,
                    ]);
                } else {
                    $guru->update([
                        'kode_guru' => $guru->kode_guru ?: $kode,
                        'nama' => $nama,
                    ]);
                }

                $guruByNorm[$norm] = $guru;
            }

            // 2. Impor semua Kelas + Wali Kelas
            // Kosongkan dulu wali_kelas_id di TA aktif agar tidak bentrok unique constraint saat remap
            Kelas::where('tahun_ajaran_id', $ta->id)->update(['wali_kelas_id' => null]);

            $kelasByNama = [];
            $waliTerpakai = [];
            foreach ($data['kelas'] ?? [] as $k) {
                $nama = trim((string) ($k['nama'] ?? ''));
                if ($nama === '') {
                    continue;
                }
                $prog = $programByKode->get($k['program_kode'] ?? 'PPLG') ?? $programByKode->first();
                $kons = ! empty($k['konsentrasi_kode']) ? $konsByKode->get($k['konsentrasi_kode']) : null;

                $waliId = null;
                if (! empty($k['wali_kelas'])) {
                    $waliGuru = $guruByNorm[$this->norm((string) $k['wali_kelas'])] ?? null;
                    if ($waliGuru && ! in_array($waliGuru->id, $waliTerpakai, true)) {
                        $waliId = $waliGuru->id;
                        $waliTerpakai[] = $waliGuru->id;
                    }
                }

                $kelas = Kelas::updateOrCreate(
                    ['tahun_ajaran_id' => $ta->id, 'nama' => $nama],
                    [
                        'program_keahlian_id' => $prog->id,
                        'konsentrasi_keahlian_id' => $kons?->id,
                        'tingkat' => in_array($k['tingkat'] ?? 'X', ['X', 'XI', 'XII'], true) ? $k['tingkat'] : 'X',
                        'wali_kelas_id' => $waliId,
                    ],
                );
                $kelasByNama[$nama] = $kelas;
            }

            // 3. Impor semua Mata Pelajaran
            $mapelByNama = [];
            foreach (MataPelajaran::all() as $m) {
                $mapelByNama[strtoupper($m->nama)] = $m;
            }

            foreach ($data['mapel'] ?? [] as $namaMapel) {
                $namaClean = trim((string) $namaMapel);
                if ($namaClean === '') {
                    continue;
                }
                $key = strtoupper($namaClean);
                if (isset($mapelByNama[$key])) {
                    continue;
                }

                $baseKode = Str::upper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', $namaClean), 14, ''));
                if ($baseKode === '') {
                    $baseKode = 'MP';
                }
                $kode = $baseKode;
                $urut = 1;
                while (MataPelajaran::where('kode', $kode)->exists()) {
                    $kode = Str::limit($baseKode, 11, '').$urut++;
                }

                $mapel = MataPelajaran::create([
                    'kode' => $kode,
                    'nama' => $namaClean,
                    'kelompok' => 'PBM',
                ]);
                $mapelByNama[$key] = $mapel;
            }

            // 4. Impor semua Jadwal Pekan Ganjil & Genap untuk semester aktif
            Jadwal::where('semester_id', $semester->id)->delete();

            $insertRows = [];
            $now = now();
            foreach ($data['jadwal'] ?? [] as $slot) {
                $kelas = $kelasByNama[$slot['kelas'] ?? ''] ?? null;
                $mapel = $mapelByNama[strtoupper(trim((string) ($slot['mapel'] ?? '')))] ?? null;
                if (! $kelas || ! $mapel) {
                    continue;
                }
                $guruId = null;
                if (! empty($slot['guru'])) {
                    $guruId = $guruByNorm[$this->norm((string) $slot['guru'])]?->id;
                }

                $insertRows[] = [
                    'semester_id' => $semester->id,
                    'kelas_id' => $kelas->id,
                    'mata_pelajaran_id' => $mapel->id,
                    'guru_id' => $guruId,
                    'hari' => (int) $slot['hari'],
                    'pekan' => $slot['pekan'] === 'genap' ? 'genap' : 'ganjil',
                    'jam_ke_mulai' => (int) $slot['jam_ke_mulai'],
                    'jam_ke_selesai' => (int) $slot['jam_ke_selesai'],
                    'ruang' => ! empty($slot['ruang']) ? Str::limit((string) $slot['ruang'], 80, '') : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($insertRows, 300) as $chunk) {
                Jadwal::insert($chunk);
            }
        });

        $this->info(sprintf(
            'Impor selesai! Total di DB: %d guru, %d kelas, %d mata pelajaran, %d slot jadwal.',
            Guru::count(),
            Kelas::where('tahun_ajaran_id', $ta->id)->count(),
            MataPelajaran::count(),
            Jadwal::where('semester_id', $semester->id)->count(),
        ));

        return self::SUCCESS;
    }

    private function norm(string $s): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', strtolower($s));
    }
}
