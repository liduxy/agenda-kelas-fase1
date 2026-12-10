<?php

namespace App\Console\Commands;

use App\Enums\Peran;
use App\Models\AbsensiHarian;
use App\Models\AgendaKelas;
use App\Models\AnggotaKelas;
use App\Models\Guru;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KonsentrasiKeahlian;
use App\Models\MataPelajaran;
use App\Models\PemeriksaanRekap;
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

    protected $description = 'Impor data guru, kelas (termasuk status PKL), wali kelas, mata pelajaran asli, dan jadwal Pekan Ganjil & Genap dari Google Drive serta bersihkan data duplikat/dummy.';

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
            // Bersihkan entri 'PKL' dari mata_pelajaran karena PKL adalah status kegiatan kelas, bukan mata pelajaran
            MataPelajaran::whereRaw("UPPER(nama) = 'PKL' OR UPPER(kode) = 'PKL'")->delete();

            // 1. Impor semua Guru resmi (kode_guru 1..76)
            $guruByNorm = [];
            foreach (Guru::all() as $existing) {
                $guruByNorm[$this->norm($existing->nama)] = $existing;
            }

            $idGuruResmi = [];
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
                        'kode_guru' => $kode ?: $guru->kode_guru,
                        'nama' => $nama,
                    ]);
                    if ($guru->pengguna) {
                        $guru->pengguna->update(['nama' => $nama]);
                    }
                }

                $guruByNorm[$norm] = $guru;
                $idGuruResmi[] = $guru->id;
            }

            // 2. Impor 52 Kelas resmi + Wali Kelas + Status PKL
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

                $sedangPkl = (bool) ($k['sedang_pkl'] ?? false);
                $existingKelas = Kelas::where('tahun_ajaran_id', $ta->id)->where('nama', $nama)->first();

                $kelas = Kelas::updateOrCreate(
                    ['tahun_ajaran_id' => $ta->id, 'nama' => $nama],
                    [
                        'program_keahlian_id' => $prog->id,
                        'konsentrasi_keahlian_id' => $kons?->id,
                        'tingkat' => in_array($k['tingkat'] ?? 'X', ['X', 'XI', 'XII'], true) ? $k['tingkat'] : 'X',
                        'wali_kelas_id' => $waliId,
                        'sedang_pkl' => $sedangPkl,
                        'tanggal_mulai_pkl' => $sedangPkl
                            ? ($existingKelas?->tanggal_mulai_pkl ?? '2026-11-02')
                            : null,
                    ],
                );
                $kelasByNama[$nama] = $kelas;
            }

            // Migrasikan siswa contoh dari kelas dummy seeder ('XII GIM') ke kelas resmi 'XII PG' (atau 'XI PG')
            // lalu hapus kelas dummy yang tidak ada di Google Drive agar seluruh kelas di DB 100% berkorelasi dengan jadwal!
            $namaKelasResmi = array_keys($kelasByNama);
            $kelasTujuanMigrasi = $kelasByNama['XII PG'] ?? $kelasByNama['XI PG'] ?? reset($kelasByNama);
            $kelasDummy = Kelas::where('tahun_ajaran_id', $ta->id)
                ->whereNotIn('nama', $namaKelasResmi)
                ->get();

            foreach ($kelasDummy as $dummy) {
                if ($kelasTujuanMigrasi) {
                    foreach (AnggotaKelas::where('kelas_id', $dummy->id)->get() as $ak) {
                        AnggotaKelas::firstOrCreate(
                            ['kelas_id' => $kelasTujuanMigrasi->id, 'siswa_id' => $ak->siswa_id],
                            ['nomor_urut' => $ak->nomor_urut, 'jabatan' => $ak->jabatan],
                        );
                        $ak->delete();
                    }
                    AbsensiHarian::where('kelas_id', $dummy->id)->delete();
                    AgendaKelas::where('kelas_id', $dummy->id)->delete();
                    PemeriksaanRekap::where('kelas_id', $dummy->id)->delete();
                }
                Jadwal::where('kelas_id', $dummy->id)->delete();
                $dummy->delete();
            }

            // 3. Impor semua Mata Pelajaran bersih (tanpa PKL)
            $mapelByNama = [];
            foreach (MataPelajaran::all() as $m) {
                $mapelByNama[strtoupper($m->nama)] = $m;
            }

            $idMapelAktif = [];
            foreach ($data['mapel'] ?? [] as $namaMapel) {
                $namaClean = trim((string) $namaMapel);
                if ($namaClean === '' || strtoupper($namaClean) === 'PKL') {
                    continue;
                }
                $key = strtoupper($namaClean);
                if (isset($mapelByNama[$key])) {
                    $idMapelAktif[] = $mapelByNama[$key]->id;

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
                $idMapelAktif[] = $mapel->id;
            }

            // 4. Impor semua Jadwal Pekan Ganjil & Genap (termasuk jadwal mapel asli Kelas XII!)
            // Kosongkan jadwal_id pada agenda lama sebelum mengganti baris jadwal
            AgendaKelas::whereNotNull('jadwal_id')->update(['jadwal_id' => null]);
            Jadwal::where('semester_id', $semester->id)->delete();

            $insertRows = [];
            $now = now();
            foreach ($data['jadwal'] ?? [] as $slot) {
                $namaMapelSlot = strtoupper(trim((string) ($slot['mapel'] ?? '')));
                if ($namaMapelSlot === '' || $namaMapelSlot === 'PKL') {
                    continue;
                }
                $kelas = $kelasByNama[$slot['kelas'] ?? ''] ?? null;
                $mapel = $mapelByNama[$namaMapelSlot] ?? null;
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

            // 5. Bersihkan Guru duplikat hasil ekstraksi lama (kode_guru = null & tidak punya referensi)
            $guruTerpakaiAgenda = AgendaKelas::whereNotNull('guru_id')->distinct()->pluck('guru_id')->all();
            $guruUsang = Guru::whereNotIn('id', $idGuruResmi)
                ->whereNull('kode_guru')
                ->whereNotIn('id', $guruTerpakaiAgenda)
                ->whereDoesntHave('jadwal')
                ->whereDoesntHave('kelasWali')
                ->get();
            foreach ($guruUsang as $gu) {
                $penggunaId = $gu->pengguna_id;
                $gu->delete();
                if ($penggunaId) {
                    User::where('id', $penggunaId)->where('peran', Peran::Guru)->delete();
                }
            }

            // 6. Bersihkan Mata Pelajaran hasil ekstraksi lama yang kotor dan tidak lagi dipakai di jadwal maupun agenda
            $mapelTerpakaiAgenda = AgendaKelas::whereNotNull('mata_pelajaran_id')->distinct()->pluck('mata_pelajaran_id')->all();
            MataPelajaran::whereNotIn('id', $idMapelAktif)
                ->whereNotIn('id', $mapelTerpakaiAgenda)
                ->whereDoesntHave('jadwal')
                ->delete();
        });

        $this->info(sprintf(
            'Impor & sinkronisasi selesai! Total di DB: %d guru, %d kelas (%d sedang PKL), %d mata pelajaran, %d slot jadwal.',
            Guru::count(),
            Kelas::where('tahun_ajaran_id', $ta->id)->count(),
            Kelas::where('tahun_ajaran_id', $ta->id)->where('sedang_pkl', true)->count(),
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
