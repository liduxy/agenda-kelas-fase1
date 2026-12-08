import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    BookOpen,
    CalendarDays,
    Clock,
    GraduationCap,
    LayoutGrid,
    LogIn,
    Printer,
    Search,
    Users,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Auth } from '@/types';

type SlotJadwal = {
    id: number;
    kelas_id: number;
    kelas: string;
    program_kode: string;
    mata_pelajaran: string;
    kode_mapel: string;
    guru_id: number | null;
    guru: string | null;
    hari: number;
    jam_ke_mulai: number;
    jam_ke_selesai: number;
    ruang: string | null;
};

type JamInfo = {
    jam_ke: number;
    waktu_mulai: string;
    waktu_selesai: string;
    keterangan: string | null;
};

type Props = {
    hariIni: { tanggal: string; hari_ke: number; pekan: 'ganjil' | 'genap' | 'libur'; keterangan: string | null };
    semester: { label: string; tahun_ajaran: string; jenis: string } | null;
    statistik: { total_kelas: number; total_guru: number; total_program: number; total_slot: number };
    daftarProgram: Array<{ id: number; kode: string; nama: string }>;
    daftarKelas: Array<{ id: number; nama: string; tingkat: string; program_id: number; program_kode: string | null; wali_kelas: string | null }>;
    daftarGuru: Array<{ id: number; kode_guru: string | null; nama: string }>;
    kelasTerpilih: { id: number; nama: string; program_kode: string | null; wali_kelas: string | null } | null;
    guruTerpilih: { id: number; kode_guru: string | null; nama: string } | null;
    slotJadwal: SlotJadwal[];
    jamPelajaran: Record<string, JamInfo[]>;
    filter: {
        mode: 'kelas' | 'guru' | 'harian';
        pekan: 'ganjil' | 'genap';
        kelas_id: number | null;
        guru_id: number | null;
        hari: number;
        program_id: number | null;
        cari: string;
    };
};

const DAFTAR_HARI = [
    { id: 1, nama: 'Senin', pembiasaan: 'Upacara Bendera' },
    { id: 2, nama: 'Selasa', pembiasaan: 'Budaya Positif: Apel Pagi' },
    { id: 3, nama: 'Rabu', pembiasaan: 'Budaya Positif: BERSEKA' },
    { id: 4, nama: 'Kamis', pembiasaan: 'Budaya Positif: Kebugaran Jasmani' },
    { id: 5, nama: "Jum'at", pembiasaan: 'Budaya Positif: Keagamaan' },
];

const JAM_LIST = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];

// Palet warna lembut ala aSc Timetables, deterministik per nama mata pelajaran
const PALET_WARNA = [
    'bg-blue-50 border-blue-200 text-blue-950 dark:bg-blue-950/40 dark:border-blue-800 dark:text-blue-100',
    'bg-emerald-50 border-emerald-200 text-emerald-950 dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-100',
    'bg-amber-50 border-amber-200 text-amber-950 dark:bg-amber-950/40 dark:border-amber-800 dark:text-amber-100',
    'bg-violet-50 border-violet-200 text-violet-950 dark:bg-violet-950/40 dark:border-violet-800 dark:text-violet-100',
    'bg-rose-50 border-rose-200 text-rose-950 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-100',
    'bg-cyan-50 border-cyan-200 text-cyan-950 dark:bg-cyan-950/40 dark:border-cyan-800 dark:text-cyan-100',
    'bg-orange-50 border-orange-200 text-orange-950 dark:bg-orange-950/40 dark:border-orange-800 dark:text-orange-100',
    'bg-teal-50 border-teal-200 text-teal-950 dark:bg-teal-950/40 dark:border-teal-800 dark:text-teal-100',
    'bg-indigo-50 border-indigo-200 text-indigo-950 dark:bg-indigo-950/40 dark:border-indigo-800 dark:text-indigo-100',
    'bg-fuchsia-50 border-fuchsia-200 text-fuchsia-950 dark:bg-fuchsia-950/40 dark:border-fuchsia-800 dark:text-fuchsia-100',
];

function warnaMapel(kunci: string): string {
    if (kunci.toUpperCase() === 'PKL') {
        return 'bg-slate-100 border-slate-300 text-slate-800 dark:bg-slate-800/70 dark:border-slate-600 dark:text-slate-100';
    }
    let hash = 0;
    for (let i = 0; i < kunci.length; i++) {
        hash = (hash * 31 + kunci.charCodeAt(i)) >>> 0;
    }
    return PALET_WARNA[hash % PALET_WARNA.length];
}

/**
 * Susun sel-sel satu baris (Jam 1..11) dengan `colSpan` otomatis persis gaya aSc Timetables.
 */
function bangunSelBaris(
    slots: SlotJadwal[],
    hariId: number,
    pembiasaanLabel?: string,
): Array<{ type: 'slot'; slot: SlotJadwal; span: number } | { type: 'pembiasaan'; label: string } | { type: 'kosong'; jam: number } | { type: 'tutup' }> {
    const maksJam = hariId === 5 ? 10 : 11;
    const hasil: Array<{ type: 'slot'; slot: SlotJadwal; span: number } | { type: 'pembiasaan'; label: string } | { type: 'kosong'; jam: number } | { type: 'tutup' }> = [];

    let jam = 1;
    while (jam <= 11) {
        if (jam > maksJam) {
            hasil.push({ type: 'tutup' });
            jam++;
            continue;
        }

        const cocok = slots.find((s) => s.jam_ke_mulai === jam);
        if (cocok) {
            const akhir = Math.min(maksJam, Math.max(jam, cocok.jam_ke_selesai));
            const span = akhir - jam + 1;
            hasil.push({ type: 'slot', slot: cocok, span });
            jam = akhir + 1;
            continue;
        }

        if (jam === 1 && pembiasaanLabel) {
            hasil.push({ type: 'pembiasaan', label: pembiasaanLabel });
            jam++;
            continue;
        }

        hasil.push({ type: 'kosong', jam });
        jam++;
    }

    return hasil;
}

export default function Welcome({
    hariIni,
    semester,
    statistik,
    daftarProgram,
    daftarKelas,
    daftarGuru,
    kelasTerpilih,
    guruTerpilih,
    slotJadwal,
    jamPelajaran,
    filter,
}: Props) {
    const { auth } = usePage<{ auth?: Auth | null }>().props;
    const [cari, setCari] = useState(filter.cari);

    const terapkan = (patch: Record<string, string | number | null>) => {
        router.get(
            '/',
            {
                mode: filter.mode,
                pekan: filter.pekan,
                kelas_id: filter.kelas_id ?? '',
                guru_id: filter.guru_id ?? '',
                hari: filter.hari,
                program_id: filter.program_id ?? '',
                cari,
                ...patch,
            },
            { preserveState: true, replace: true },
        );
    };

    const jamHeader = useMemo(() => {
        const refHari = filter.mode === 'harian' ? String(filter.hari) : '2';
        const list = jamPelajaran[refHari] ?? jamPelajaran['1'] ?? [];
        const map: Record<number, JamInfo> = {};
        for (const item of list) {
            map[item.jam_ke] = item;
        }
        return map;
    }, [jamPelajaran, filter.mode, filter.hari]);

    // Untuk mode Rekap Harian Semua Kelas: kelompokkan slot berdasarkan kelas_id
    const barisHarianKelas = useMemo(() => {
        if (filter.mode !== 'harian') return [];
        const byKelas = new Map<number, SlotJadwal[]>();
        for (const s of slotJadwal) {
            const arr = byKelas.get(s.kelas_id) ?? [];
            arr.push(s);
            byKelas.set(s.kelas_id, arr);
        }
        const q = cari.trim().toLowerCase();
        return daftarKelas
            .filter((k) => {
                if (!q) return true;
                if (k.nama.toLowerCase().includes(q) || (k.wali_kelas ?? '').toLowerCase().includes(q)) {
                    return true;
                }
                return byKelas.has(k.id);
            })
            .map((k) => ({ kelas: k, slots: byKelas.get(k.id) ?? [] }));
    }, [filter.mode, slotJadwal, daftarKelas, cari]);

    const hariAktifObj = DAFTAR_HARI.find((h) => h.id === filter.hari) ?? DAFTAR_HARI[0];

    return (
        <>
            <Head title="Jadwal PBM — SMK Negeri 1 Kawali" />

            <div className="min-h-screen bg-muted/30 text-foreground">
                {/* Header Publik */}
                <header className="sticky top-0 z-30 border-b bg-background/95 backdrop-blur print:hidden">
                    <div className="mx-auto flex max-w-[1440px] flex-wrap items-center justify-between gap-3 px-4 py-3 md:px-6">
                        <div className="flex items-center gap-3">
                            <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-primary text-primary-foreground shadow-sm">
                                <GraduationCap className="h-5 w-5" />
                            </div>
                            <div>
                                <div className="text-base font-bold leading-tight">
                                    SMK Negeri 1 Kawali — Jadwal PBM & Buku Agenda Kelas
                                </div>
                                <div className="text-xs text-muted-foreground">
                                    {semester?.label ?? 'Tahun Ajaran 2026/2027'} &bull; {hariIni.tanggal}
                                </div>
                            </div>
                        </div>

                        <div className="flex items-center gap-2">
                            <Badge
                                variant={hariIni.pekan === 'genap' ? 'default' : 'secondary'}
                                className="px-3 py-1 text-xs font-semibold"
                            >
                                {hariIni.pekan === 'libur'
                                    ? 'Hari Libur'
                                    : `Minggu Ini: PEKAN ${hariIni.pekan.toUpperCase()}`}
                            </Badge>
                            <Button size="sm" variant="outline" onClick={() => window.print()}>
                                <Printer className="mr-1.5 h-4 w-4" /> Cetak
                            </Button>
                            {auth?.user ? (
                                <Button size="sm" asChild>
                                    <Link href="/dashboard">
                                        <LayoutGrid className="mr-1.5 h-4 w-4" /> Dasbor ({auth.user.nama.split(' ')[0]})
                                    </Link>
                                </Button>
                            ) : (
                                <Button size="sm" asChild>
                                    <Link href="/login">
                                        <LogIn className="mr-1.5 h-4 w-4" /> Masuk
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </div>
                </header>

                <main className="mx-auto flex max-w-[1440px] flex-col gap-5 px-4 py-5 md:px-6">
                    {/* Ringkasan Singkat */}
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 print:hidden">
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between pb-2">
                                <CardDescription>Status Pekan Aktif</CardDescription>
                                <CalendarDays className="h-4 w-4 text-primary" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-xl font-bold uppercase">
                                    Pekan {filter.pekan}
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    Jadwal PBM Versi 1.7 (Resmi Kurikulum)
                                </p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between pb-2">
                                <CardDescription>Rombongan Belajar</CardDescription>
                                <GraduationCap className="h-4 w-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-xl font-bold">{statistik.total_kelas} Kelas</div>
                                <p className="text-xs text-muted-foreground">
                                    {statistik.total_program} Program Keahlian
                                </p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between pb-2">
                                <CardDescription>Guru Pengampu</CardDescription>
                                <Users className="h-4 w-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-xl font-bold">{statistik.total_guru} Guru</div>
                                <p className="text-xs text-muted-foreground">Terhubung dengan jadwal & wali kelas</p>
                            </CardContent>
                        </Card>
                        <Card>
                            <CardHeader className="flex flex-row items-center justify-between pb-2">
                                <CardDescription>Total Slot Jadwal</CardDescription>
                                <BookOpen className="h-4 w-4 text-muted-foreground" />
                            </CardHeader>
                            <CardContent>
                                <div className="text-xl font-bold">{statistik.total_slot} Blok</div>
                                <p className="text-xs text-muted-foreground">
                                    Tersedia pada Pekan {filter.pekan}
                                </p>
                            </CardContent>
                        </Card>
                    </div>

                    {/* Panel Filter & Mode Tampilan aSc */}
                    <Card className="print:hidden">
                        <CardContent className="space-y-4 pt-5">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                {/* Tab Mode */}
                                <div className="flex flex-wrap gap-1.5">
                                    <Button
                                        size="sm"
                                        variant={filter.mode === 'kelas' ? 'default' : 'outline'}
                                        onClick={() => terapkan({ mode: 'kelas' })}
                                    >
                                        Matriks Per Kelas (aSc)
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant={filter.mode === 'guru' ? 'default' : 'outline'}
                                        onClick={() => terapkan({ mode: 'guru' })}
                                    >
                                        Matriks Per Guru (aSc)
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant={filter.mode === 'harian' ? 'default' : 'outline'}
                                        onClick={() => terapkan({ mode: 'harian' })}
                                    >
                                        Rekap Harian Semua Kelas
                                    </Button>
                                </div>

                                {/* Toggle Pekan Genap / Ganjil */}
                                <div className="flex items-center gap-1.5">
                                    <span className="text-xs font-medium text-muted-foreground">Pekan:</span>
                                    <Button
                                        size="sm"
                                        variant={filter.pekan === 'genap' ? 'default' : 'outline'}
                                        onClick={() => terapkan({ pekan: 'genap' })}
                                    >
                                        Pekan Genap {hariIni.pekan === 'genap' ? '(Sekarang)' : ''}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant={filter.pekan === 'ganjil' ? 'default' : 'outline'}
                                        onClick={() => terapkan({ pekan: 'ganjil' })}
                                    >
                                        Pekan Ganjil {hariIni.pekan === 'ganjil' ? '(Sekarang)' : ''}
                                    </Button>
                                </div>
                            </div>

                            {/* Filter Kontekstual */}
                            <div className="flex flex-wrap items-end gap-3">
                                {filter.mode !== 'guru' && (
                                    <div className="min-w-[170px]">
                                        <Label className="text-xs">Program Keahlian</Label>
                                        <select
                                            className="mt-1 flex h-9 w-full rounded-md border bg-background px-3 text-sm"
                                            value={filter.program_id ?? ''}
                                            onChange={(e) => terapkan({ program_id: e.target.value, kelas_id: '' })}
                                        >
                                            <option value="">Semua Program</option>
                                            {daftarProgram.map((p) => (
                                                <option key={p.id} value={p.id}>
                                                    {p.kode} — {p.nama}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                )}

                                {filter.mode === 'kelas' && (
                                    <div className="min-w-[230px]">
                                        <Label className="text-xs">Pilih Kelas</Label>
                                        <select
                                            className="mt-1 flex h-9 w-full rounded-md border bg-background px-3 text-sm"
                                            value={filter.kelas_id ?? ''}
                                            onChange={(e) => terapkan({ kelas_id: e.target.value })}
                                        >
                                            {daftarKelas.map((k) => (
                                                <option key={k.id} value={k.id}>
                                                    {k.nama} {k.wali_kelas ? `— ${k.wali_kelas}` : ''}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                )}

                                {filter.mode === 'guru' && (
                                    <div className="min-w-[260px]">
                                        <Label className="text-xs">Pilih Guru</Label>
                                        <select
                                            className="mt-1 flex h-9 w-full rounded-md border bg-background px-3 text-sm"
                                            value={filter.guru_id ?? ''}
                                            onChange={(e) => terapkan({ guru_id: e.target.value })}
                                        >
                                            {daftarGuru.map((g) => (
                                                <option key={g.id} value={g.id}>
                                                    {g.kode_guru ? `[${g.kode_guru}] ` : ''}
                                                    {g.nama}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                )}

                                {filter.mode === 'harian' && (
                                    <div>
                                        <Label className="text-xs">Hari</Label>
                                        <div className="mt-1 flex gap-1">
                                            {DAFTAR_HARI.map((h) => (
                                                <Button
                                                    key={h.id}
                                                    type="button"
                                                    size="sm"
                                                    variant={filter.hari === h.id ? 'default' : 'outline'}
                                                    onClick={() => terapkan({ hari: h.id })}
                                                >
                                                    {h.nama}
                                                </Button>
                                            ))}
                                        </div>
                                    </div>
                                )}

                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        terapkan({ cari });
                                    }}
                                    className="flex flex-1 min-w-[220px] gap-2"
                                >
                                    <Input
                                        value={cari}
                                        onChange={(e) => setCari(e.target.value)}
                                        placeholder="Cari mapel, guru, ruang, atau kelas..."
                                    />
                                    <Button type="submit" variant="secondary">
                                        <Search className="h-4 w-4" />
                                    </Button>
                                </form>
                            </div>
                        </CardContent>
                    </Card>

                    {/* TABEL MATRIKS aSc TIMETABLES */}
                    <Card className="overflow-hidden">
                        <CardHeader className="border-b bg-muted/40 py-4">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <CardTitle className="text-lg">
                                        {filter.mode === 'kelas' && (
                                            <>
                                                Jadwal Kelas {kelasTerpilih?.nama ?? '-'} — Pekan{' '}
                                                <span className="uppercase">{filter.pekan}</span>
                                            </>
                                        )}
                                        {filter.mode === 'guru' && (
                                            <>
                                                Jadwal Guru: {guruTerpilih?.nama ?? '-'} — Pekan{' '}
                                                <span className="uppercase">{filter.pekan}</span>
                                            </>
                                        )}
                                        {filter.mode === 'harian' && (
                                            <>
                                                Rekap Jadwal Hari {hariAktifObj.nama} (Semua Kelas) — Pekan{' '}
                                                <span className="uppercase">{filter.pekan}</span>
                                            </>
                                        )}
                                    </CardTitle>
                                    <CardDescription className="mt-0.5 flex flex-wrap items-center gap-3">
                                        {filter.mode === 'kelas' && kelasTerpilih?.wali_kelas && (
                                            <span>
                                                Wali Kelas: <strong>{kelasTerpilih.wali_kelas}</strong>
                                            </span>
                                        )}
                                        <span className="inline-flex items-center gap-1">
                                            <Clock className="h-3.5 w-3.5" />
                                            Istirahat 1 (MBG): 09:00–09:45 (Senin 09:15–10:00) &bull; Istirahat 2: 11:45–12:45 (Jumat 11:45–13:00)
                                        </span>
                                    </CardDescription>
                                </div>
                                <Badge variant="outline" className="text-xs">
                                    {semester?.label ?? 'Semester Ganjil 2026/2027'}
                                </Badge>
                            </div>
                        </CardHeader>

                        <CardContent className="p-0 overflow-x-auto">
                            <table className="w-full min-w-[1050px] border-collapse text-xs">
                                <thead>
                                    <tr className="bg-muted/60 text-center">
                                        <th className="w-28 border p-2 font-semibold">
                                            {filter.mode === 'harian' ? 'Kelas' : 'Hari'}
                                        </th>
                                        {JAM_LIST.map((jam) => (
                                            <th key={jam} className="border p-1.5 min-w-[92px]">
                                                <div className="text-sm font-bold">{jam}</div>
                                                {jamHeader[jam] && (
                                                    <div className="text-[10px] font-normal text-muted-foreground">
                                                        {jamHeader[jam].waktu_mulai}–{jamHeader[jam].waktu_selesai}
                                                    </div>
                                                )}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>

                                <tbody>
                                    {/* MODE PER KELAS & PER GURU: Baris = Senin..Jumat */}
                                    {filter.mode !== 'harian' &&
                                        DAFTAR_HARI.map((h) => {
                                            const slotHari = slotJadwal.filter((s) => s.hari === h.id);
                                            const selBaris = bangunSelBaris(
                                                slotHari,
                                                h.id,
                                                filter.mode === 'kelas' ? h.pembiasaan : undefined,
                                            );
                                            const adalahHariIni = hariIni.hari_ke === h.id;

                                            return (
                                                <tr key={h.id} className={adalahHariIni ? 'bg-primary/[0.03]' : ''}>
                                                    <td className="border p-2.5 text-center font-bold align-middle">
                                                        <div className="text-sm">{h.nama}</div>
                                                        {adalahHariIni && (
                                                            <Badge className="mt-1 text-[10px]">Hari Ini</Badge>
                                                        )}
                                                    </td>
                                                    {selBaris.map((cell, idx) => {
                                                        if (cell.type === 'tutup') {
                                                            return (
                                                                <td
                                                                    key={idx}
                                                                    className="border bg-muted/50 text-center text-[10px] text-muted-foreground"
                                                                >
                                                                    —
                                                                </td>
                                                            );
                                                        }
                                                        if (cell.type === 'pembiasaan') {
                                                            return (
                                                                <td
                                                                    key={idx}
                                                                    className="border bg-amber-50/70 p-2 text-center align-middle dark:bg-amber-950/20"
                                                                >
                                                                    <div className="text-[11px] font-semibold leading-snug text-amber-900 dark:text-amber-200">
                                                                        {cell.label}
                                                                    </div>
                                                                </td>
                                                            );
                                                        }
                                                        if (cell.type === 'kosong') {
                                                            return (
                                                                <td key={idx} className="border p-1 text-center text-muted-foreground/40">
                                                                    ·
                                                                </td>
                                                            );
                                                        }

                                                        const { slot, span } = cell;
                                                        return (
                                                            <td
                                                                key={idx}
                                                                colSpan={span}
                                                                className="border p-1 align-top"
                                                            >
                                                                <div
                                                                    className={`flex h-full min-h-[76px] flex-col justify-between rounded-md border p-2 ${warnaMapel(slot.mata_pelajaran)}`}
                                                                >
                                                                    <div className="flex items-start justify-between gap-1 text-[10px] opacity-80">
                                                                        <span className="font-mono">
                                                                            Jam {slot.jam_ke_mulai}–{slot.jam_ke_selesai}
                                                                        </span>
                                                                        {slot.ruang && (
                                                                            <span className="truncate font-semibold">
                                                                                {slot.ruang}
                                                                            </span>
                                                                        )}
                                                                    </div>
                                                                    <div className="my-1 text-center text-xs font-bold leading-tight">
                                                                        {slot.mata_pelajaran}
                                                                    </div>
                                                                    <div className="text-center text-[11px] opacity-90">
                                                                        {filter.mode === 'guru'
                                                                            ? `Kelas ${slot.kelas}`
                                                                            : slot.guru ?? 'Praktik Lapangan'}
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        );
                                                    })}
                                                </tr>
                                            );
                                        })}

                                    {/* MODE REKAP HARIAN SEMUA KELAS: Baris = 52 Kelas */}
                                    {filter.mode === 'harian' &&
                                        barisHarianKelas.map(({ kelas, slots }) => {
                                            const selBaris = bangunSelBaris(
                                                slots,
                                                filter.hari,
                                                hariAktifObj.pembiasaan,
                                            );
                                            return (
                                                <tr key={kelas.id} className="hover:bg-muted/20">
                                                    <td className="border p-2 align-middle">
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                terapkan({ mode: 'kelas', kelas_id: kelas.id })
                                                            }
                                                            className="text-left font-bold hover:text-primary hover:underline"
                                                        >
                                                            {kelas.nama}
                                                        </button>
                                                        {kelas.wali_kelas && (
                                                            <div className="truncate max-w-[115px] text-[10px] text-muted-foreground">
                                                                {kelas.wali_kelas}
                                                            </div>
                                                        )}
                                                    </td>
                                                    {selBaris.map((cell, idx) => {
                                                        if (cell.type === 'tutup') {
                                                            return (
                                                                <td key={idx} className="border bg-muted/50 text-center text-[10px] text-muted-foreground">
                                                                    —
                                                                </td>
                                                            );
                                                        }
                                                        if (cell.type === 'pembiasaan') {
                                                            return (
                                                                <td key={idx} className="border bg-amber-50/50 p-1 text-center text-[10px] font-medium text-amber-900 dark:bg-amber-950/20 dark:text-amber-200">
                                                                    Pembiasaan
                                                                </td>
                                                            );
                                                        }
                                                        if (cell.type === 'kosong') {
                                                            return <td key={idx} className="border p-1" />;
                                                        }
                                                        const { slot, span } = cell;
                                                        return (
                                                            <td key={idx} colSpan={span} className="border p-1 align-top">
                                                                <div
                                                                    className={`rounded border px-1.5 py-1 ${warnaMapel(slot.mata_pelajaran)}`}
                                                                >
                                                                    <div className="truncate font-bold text-[11px]">
                                                                        {slot.mata_pelajaran}
                                                                    </div>
                                                                    <div className="truncate text-[10px] opacity-85">
                                                                        {slot.guru ?? 'PKL'}
                                                                        {slot.ruang ? ` • ${slot.ruang}` : ''}
                                                                    </div>
                                                                </div>
                                                            </td>
                                                        );
                                                    })}
                                                </tr>
                                            );
                                        })}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>

                    <footer className="pb-6 text-center text-xs text-muted-foreground print:hidden">
                        Sistem Buku Administrasi Agenda Kelas &bull; SMK Negeri 1 Kawali &bull; Jl. Talagasari No. 35, Kawali, Kab. Ciamis
                    </footer>
                </main>
            </div>
        </>
    );
}
