<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Administrasi Kelas — {{ $rekap['kelas']->nama }}</title>
    <style>
        @page { margin: 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #111; }
        .page-break { page-break-after: always; }
        .kop { text-align: center; border-bottom: 2px solid #000; padding-bottom: 6px; margin-bottom: 10px; }
        .kop h3, .kop h2, .kop p { margin: 1px 0; }
        .kop h2 { font-size: 13px; letter-spacing: 0.5px; }
        .kop h3 { font-size: 10px; font-weight: normal; }
        .kop p { font-size: 8px; }
        .cover { text-align: center; border: 3px double #1d4ed8; padding: 36px 24px; margin-top: 10px; }
        .cover h1 { font-size: 20px; margin: 4px 0; color: #1e3a8a; }
        .cover h2 { font-size: 15px; margin: 12px 0; }
        .judul-bagian { text-align: center; font-weight: bold; font-size: 11px; margin: 6px 0 8px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #333; padding: 3px 4px; vertical-align: top; }
        th { background: #e5e7eb; text-align: center; font-weight: bold; }
        .center { text-align: center; }
        .ttd-grid { width: 100%; border: none; margin-top: 14px; }
        .ttd-grid td { border: none; width: 33%; text-align: center; vertical-align: bottom; padding: 4px; }
        .ttd-img { max-height: 48px; max-width: 120px; display: block; margin: 4px auto; }
        .paraf-img { max-height: 22px; max-width: 50px; }
        .meta { margin-bottom: 6px; font-size: 9.5px; }
        .badge-kosong { color: #b91c1c; font-weight: bold; }
    </style>
</head>
<body>
    {{-- HALAMAN 1: SAMPUL BUKU ADMINISTRASI KELAS --}}
    <div class="cover page-break">
        <h1>BUKU ADMINISTRASI KELAS</h1>
        <p style="font-size:12px;">TAHUN PELAJARAN {{ $rekap['kelas']->tahunAjaran?->nama ?? '2026 / 2027' }}</p>
        <p style="font-size:12px; font-weight:bold; margin-top:10px;">
            REKAP {{ $rentang === 'triwulan' ? 'TRIWULAN (3 BULAN — AUDIT PENGAWAS)' : 'BULANAN (1 BULAN)' }}
        </p>
        <p style="font-size:11px; text-transform:uppercase;">PERIODE: {{ $rekap['periode']['label'] }}</p>

        <p style="margin: 18px 0 6px; font-size: 11px;">
            CATATAN KEMAJUAN &bull; AGENDA KELAS &bull; DAFTAR HADIR HARIAN SISWA
        </p>

        <h2>KELAS : {{ $rekap['kelas']->nama }}</h2>
        <p style="font-size:10px;">
            Program Keahlian: {{ $rekap['kelas']->programKeahlian?->nama ?? '-' }}
            @if($rekap['kelas']->konsentrasiKeahlian)
                ({{ $rekap['kelas']->konsentrasiKeahlian->nama }})
            @endif
        </p>
        <p style="font-size:10px;">Wali Kelas: {{ $rekap['kelas']->waliKelas?->nama ?? '-' }}</p>

        <div style="margin-top: 40px;">
            <p style="font-size:10px;">PEMERINTAH DAERAH PROVINSI JAWA BARAT</p>
            <p style="font-size:10px;">DINAS PENDIDIKAN — CABANG DINAS PENDIDIKAN WILAYAH XIII</p>
            <p style="font-size:13px; font-weight:bold;">SMK NEGERI 1 KAWALI</p>
            <p style="font-size:9px;">Jalan Talagasari No. 35 Tlp. (0265) 791727 E-mail: smkn1kawali@gmail.com — Kawali, Kab. Ciamis 46253</p>
        </div>
    </div>

    {{-- HALAMAN 2: DAFTAR HADIR HARIAN SISWA --}}
    <div class="page-break">
        <div class="kop">
            <h3>PEMERINTAH PROVINSI JAWA BARAT &bull; DINAS PENDIDIKAN &bull; CABANG DINAS PENDIDIKAN WILAYAH XIII</h3>
            <h2>SMK NEGERI 1 KAWALI</h2>
            <p>Jalan Talagasari No. 35 Telp. (0265) 791727 E-mail: smkn1kawali@gmail.com Kawali - Ciamis</p>
        </div>

        <div class="judul-bagian">DAFTAR HADIR HARIAN SISWA</div>
        <div class="meta">
            <strong>Kelas:</strong> {{ $rekap['kelas']->nama }} &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>Periode:</strong> {{ $rekap['periode']['label'] }} &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>Jumlah Siswa:</strong> {{ $rekap['ringkasan']['jumlah_siswa'] }}
        </div>

        @php
            $tampilkanTanggal = $rentang === 'bulanan';
            $jumlahHariBulan = $tampilkanTanggal ? \Carbon\Carbon::create($tahun, $bulan, 1)->daysInMonth : 0;
        @endphp

        <table>
            <thead>
                <tr>
                    <th rowspan="2" style="width:22px;">Urt</th>
                    <th rowspan="2" style="width:65px;">No. Induk</th>
                    <th rowspan="2">NAMA SISWA</th>
                    @if($tampilkanTanggal)
                        <th colspan="{{ $jumlahHariBulan }}">TANGGAL</th>
                    @endif
                    <th colspan="3">JUMLAH</th>
                </tr>
                <tr>
                    @if($tampilkanTanggal)
                        @for($d = 1; $d <= $jumlahHariBulan; $d++)
                            <th style="width:14px; font-size:7.5px;">{{ $d }}</th>
                        @endfor
                    @endif
                    <th style="width:20px;">S</th>
                    <th style="width:20px;">I</th>
                    <th style="width:20px;">A</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rekap['rekap_siswa'] as $idx => $s)
                    <tr>
                        <td class="center">{{ $s['nomor_urut'] ?? ($idx + 1) }}</td>
                        <td class="center">{{ $s['nis'] }}</td>
                        <td>{{ $s['nama'] }}</td>
                        @if($tampilkanTanggal)
                            @for($d = 1; $d <= $jumlahHariBulan; $d++)
                                @php
                                    $tglKey = sprintf('%04d-%02d-%02d', $tahun, $bulan, $d);
                                    $simbol = $s['harian'][$tglKey] ?? '';
                                    $tampil = $simbol === 'H' ? '✓' : $simbol;
                                @endphp
                                <td class="center" style="font-size:7.5px;">{{ $tampil }}</td>
                            @endfor
                        @endif
                        <td class="center">{{ $s['sakit'] }}</td>
                        <td class="center">{{ $s['izin'] }}</td>
                        <td class="center">{{ $s['alfa'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $tampilkanTanggal ? $jumlahHariBulan + 6 : 6 }}" class="center">Belum ada data siswa di kelas ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <table class="ttd-grid">
            <tr>
                <td>
                    Mengetahui,<br>Kepala SMK Negeri 1 Kawali<br>
                    @if($kepsekTtdPath)
                        <img src="{{ $kepsekTtdPath }}" class="ttd-img" alt="TTD Kepsek">
                    @else
                        <div style="height:46px;"></div>
                    @endif
                    <strong><u>{{ $kepsekNama }}</u></strong><br>
                    NIP. {{ $kepsekNip }}
                </td>
                <td></td>
                <td>
                    Kawali, {{ now()->translatedFormat('d F Y') }}<br>Wali Kelas {{ $rekap['kelas']->nama }}<br>
                    @if($waliTtdPath)
                        <img src="{{ $waliTtdPath }}" class="ttd-img" alt="TTD Wali Kelas">
                    @else
                        <div style="height:46px;"></div>
                    @endif
                    <strong><u>{{ $rekap['kelas']->waliKelas?->nama ?? '..............................' }}</u></strong><br>
                    NIP. {{ $rekap['kelas']->waliKelas?->nip ?? '..............................' }}
                </td>
            </tr>
        </table>
    </div>

    {{-- HALAMAN 3: CATATAN AGENDA KELAS --}}
    <div>
        <div class="kop">
            <h3>SMK NEGERI 1 KAWALI — REKAP AGENDA KELAS</h3>
            <h2>KELAS {{ $rekap['kelas']->nama }} ({{ $rekap['periode']['label'] }})</h2>
        </div>

        <div class="meta">
            <strong>Agenda Terisi:</strong> {{ $rekap['ringkasan']['total_agenda_terisi'] }} entri ({{ $rekap['ringkasan']['total_jam_terisi'] }} JP) &nbsp;&nbsp;|&nbsp;&nbsp;
            <strong>Kolom Kosong:</strong> <span class="{{ $rekap['ringkasan']['total_agenda_kosong'] > 0 ? 'badge-kosong' : '' }}">{{ $rekap['ringkasan']['total_agenda_kosong'] }} slot</span>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width:72px;">Hari / Tanggal</th>
                    <th style="width:40px;">Jam ke-</th>
                    <th style="width:120px;">Prog. Diklat / Bahan Ajar</th>
                    <th>Pokok Bahasan / Bahan Ajar</th>
                    <th style="width:130px;">Tugas Individu / Kelompok</th>
                    <th style="width:105px;">Guru</th>
                    <th style="width:55px;">Paraf Guru</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rekap['daftar_agenda'] as $a)
                    @php
                        $parafFile = ($a->diparaf_pada && $a->guru?->pengguna?->tanda_tangan)
                            ? storage_path('app/public/'.$a->guru->pengguna->tanda_tangan)
                            : null;
                    @endphp
                    <tr>
                        <td>{{ $a->tanggal->translatedFormat('D, d/m/Y') }}</td>
                        <td class="center">{{ $a->jam_ke_mulai }}-{{ $a->jam_ke_selesai }}</td>
                        <td>{{ $a->program_diklat ?: ($a->mataPelajaran?->nama ?? '-') }}</td>
                        <td>
                            {{ $a->pokok_bahasan ?: ($a->catatan ?: '-') }}
                            @if($a->status !== 'terisi')
                                <br><em>[Status: {{ str_replace('_', ' ', $a->status) }}]</em>
                            @endif
                            @if($a->catatan_wali_kelas)
                                <br><small><strong>Catatan Wali/Pengawas:</strong> {{ $a->catatan_wali_kelas }}</small>
                            @endif
                        </td>
                        <td>
                            @if($a->tugas)
                                @if($a->jenis_tugas) <strong>({{ ucfirst($a->jenis_tugas) }})</strong> @endif
                                {{ $a->tugas }}
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ $a->guru?->nama ?? '-' }}</td>
                        <td class="center">
                            @if($parafFile && is_file($parafFile))
                                <img src="{{ $parafFile }}" class="paraf-img" alt="Paraf">
                            @elseif($a->diparaf_pada)
                                <em>Terparaf</em>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="center">Belum ada agenda kelas tercatat pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($rekap['agenda_kosong']->isNotEmpty())
            <p class="badge-kosong">Catatan Audit — Slot Jadwal Belum Terisi ({{ $rekap['agenda_kosong']->count() }}):</p>
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Hari</th>
                        <th>Jam ke-</th>
                        <th>Mata Pelajaran</th>
                        <th>Guru</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rekap['agenda_kosong']->take(25) as $k)
                        <tr>
                            <td class="center">{{ $k['tanggal'] }}</td>
                            <td class="center">{{ $k['hari'] }}</td>
                            <td class="center">{{ $k['jam_ke_mulai'] }}-{{ $k['jam_ke_selesai'] }}</td>
                            <td>{{ $k['mata_pelajaran'] }}</td>
                            <td>{{ $k['guru'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</body>
</html>
