import { Badge } from '@/components/ui/badge';

export type SlotMatriksAsc = {
    id: number;
    kelas_id: number;
    kelas: string;
    program_kode?: string | null;
    mata_pelajaran: string;
    kode_mapel: string;
    guru_id: number | null;
    guru: string | null;
    hari: number;
    jam_ke_mulai: number;
    jam_ke_selesai: number;
    ruang?: string | null;
    kelas_sedang_pkl?: boolean;
};

export type JamInfoAsc = {
    jam_ke: number;
    waktu_mulai: string;
    waktu_selesai: string;
    keterangan: string | null;
};

export const DAFTAR_HARI_ASC = [
    { id: 1, nama: 'Senin', pembiasaan: 'Upacara Bendera' },
    { id: 2, nama: 'Selasa', pembiasaan: 'Budaya Positif: Apel Pagi' },
    { id: 3, nama: 'Rabu', pembiasaan: 'Budaya Positif: BERSEKA' },
    { id: 4, nama: 'Kamis', pembiasaan: 'Budaya Positif: Kebugaran Jasmani' },
    { id: 5, nama: "Jum'at", pembiasaan: 'Budaya Positif: Keagamaan' },
];

export const JAM_LIST_ASC = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11];

const PALET_WARNA_ASC = [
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

export function warnaMapelAsc(kunci: string): string {
    if (kunci.toUpperCase().includes('PKL')) {
        return 'bg-slate-100 border-slate-300 text-slate-800 dark:bg-slate-800/70 dark:border-slate-600 dark:text-slate-100';
    }
    let hash = 0;
    for (let i = 0; i < kunci.length; i++) {
        hash = (hash * 31 + kunci.charCodeAt(i)) >>> 0;
    }
    return PALET_WARNA_ASC[hash % PALET_WARNA_ASC.length];
}

export type SelBarisAsc =
    | { type: 'slot'; slot: SlotMatriksAsc; span: number }
    | { type: 'pembiasaan'; label: string }
    | { type: 'kosong'; jam: number }
    | { type: 'tutup' };

export function bangunSelBarisAsc(
    slots: SlotMatriksAsc[],
    hariId: number,
    pembiasaanLabel?: string,
): SelBarisAsc[] {
    const maksJam = hariId === 5 ? 10 : 11;
    const hasil: SelBarisAsc[] = [];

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

type MatriksMingguanProps = {
    mode: 'kelas' | 'guru' | 'ruang';
    slots: SlotMatriksAsc[];
    jamHeader?: Record<number, JamInfoAsc>;
    hariIniKe?: number;
    urlAplikasiPkl?: string | null;
    onPilihKelas?: (kelasId: number) => void;
    onPilihGuru?: (guruId: number) => void;
    onPilihRuang?: (ruang: string) => void;
};

/**
 * Tabel Matriks Mingguan (Senin–Jumat x Jam 1..11) bergaya aSc Timetables.
 * Dipakai bersama oleh halaman Home publik (/), Jadwal Kelas (/jadwal-kelas), dan Jadwal Guru (/jadwal-guru)
 * dengan tautan silang interaktif antar Kelas <-> Guru <-> Ruangan.
 */
export function MatriksJadwalAsc({
    mode,
    slots,
    jamHeader = {},
    hariIniKe,
    urlAplikasiPkl,
    onPilihKelas,
    onPilihGuru,
    onPilihRuang,
}: MatriksMingguanProps) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full min-w-[1050px] border-collapse text-xs">
                <thead>
                    <tr className="bg-muted/60 text-center">
                        <th className="w-28 border p-2 font-semibold">Hari</th>
                        {JAM_LIST_ASC.map((jam) => (
                            <th key={jam} className="min-w-[92px] border p-1.5">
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
                    {DAFTAR_HARI_ASC.map((h) => {
                        const slotHari = slots.filter((s) => s.hari === h.id);
                        const selBaris = bangunSelBarisAsc(
                            slotHari,
                            h.id,
                            mode === 'kelas' ? h.pembiasaan : undefined,
                        );
                        const adalahHariIni = hariIniKe === h.id;

                        return (
                            <tr key={h.id} className={adalahHariIni ? 'bg-primary/[0.03]' : ''}>
                                <td className="border p-2.5 text-center align-middle font-bold">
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
                                            <td
                                                key={idx}
                                                className="border p-1 text-center text-muted-foreground/40"
                                            >
                                                ·
                                            </td>
                                        );
                                    }

                                    const { slot, span } = cell;
                                    const adalahPkl =
                                        slot.kode_mapel.toUpperCase() === 'PKL' ||
                                        slot.mata_pelajaran.toUpperCase() === 'PKL';

                                    return (
                                        <td key={idx} colSpan={span} className="border p-1 align-top">
                                            <div
                                                className={`flex h-full min-h-[78px] flex-col justify-between rounded-md border p-2 transition-shadow hover:shadow-sm ${warnaMapelAsc(slot.mata_pelajaran)} ${
                                                    mode === 'guru' && slot.kelas_sedang_pkl
                                                        ? 'border-dashed opacity-55'
                                                        : ''
                                                }`}
                                            >
                                                {/* Baris Atas: Jam & Ruangan (klik ruangan untuk korelasi jadwal ruangan) */}
                                                <div className="flex items-start justify-between gap-1 text-[10px] opacity-85">
                                                    <span className="font-mono">
                                                        Jam {slot.jam_ke_mulai}–{slot.jam_ke_selesai}
                                                    </span>
                                                    {slot.ruang && (
                                                        onPilihRuang && !adalahPkl ? (
                                                            <button
                                                                type="button"
                                                                onClick={() => onPilihRuang(slot.ruang!)}
                                                                title={`Lihat pemakaian ruang ${slot.ruang}`}
                                                                className="truncate rounded bg-black/5 px-1 font-semibold hover:bg-black/10 hover:underline dark:bg-white/10"
                                                            >
                                                                {slot.ruang}
                                                            </button>
                                                        ) : (
                                                            <span className="truncate font-semibold">
                                                                {slot.ruang}
                                                            </span>
                                                        )
                                                    )}
                                                </div>

                                                {/* Baris Tengah: Nama Mata Pelajaran */}
                                                <div className="my-1 text-center text-xs font-bold leading-tight">
                                                    {slot.mata_pelajaran}
                                                </div>

                                                {/* Baris Bawah: Tautan Korelasi Guru / Kelas */}
                                                <div className="text-center text-[11px] opacity-95">
                                                    {mode === 'guru' ? (
                                                        <div>
                                                            {onPilihKelas ? (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => onPilihKelas(slot.kelas_id)}
                                                                    title={`Buka jadwal Kelas ${slot.kelas}`}
                                                                    className="font-semibold underline-offset-2 hover:underline"
                                                                >
                                                                    Kelas {slot.kelas}
                                                                </button>
                                                            ) : (
                                                                <span className="font-semibold">Kelas {slot.kelas}</span>
                                                            )}
                                                            {slot.kelas_sedang_pkl && (
                                                                <span className="block text-[10px] font-semibold">
                                                                    [Kelas Sedang PKL]
                                                                </span>
                                                            )}
                                                        </div>
                                                    ) : mode === 'ruang' ? (
                                                        <div className="flex flex-col items-center gap-0.5">
                                                            {onPilihKelas ? (
                                                                <button
                                                                    type="button"
                                                                    onClick={() => onPilihKelas(slot.kelas_id)}
                                                                    className="font-bold underline-offset-2 hover:underline"
                                                                >
                                                                    {slot.kelas}
                                                                </button>
                                                            ) : (
                                                                <span className="font-bold">{slot.kelas}</span>
                                                            )}
                                                            {slot.guru &&
                                                                (onPilihGuru && slot.guru_id ? (
                                                                    <button
                                                                        type="button"
                                                                        onClick={() => onPilihGuru(slot.guru_id!)}
                                                                        className="truncate max-w-full text-[10px] underline-offset-2 hover:underline"
                                                                    >
                                                                        {slot.guru}
                                                                    </button>
                                                                ) : (
                                                                    <span className="truncate text-[10px]">{slot.guru}</span>
                                                                ))}
                                                        </div>
                                                    ) : adalahPkl ? (
                                                        urlAplikasiPkl ? (
                                                            <a
                                                                href={urlAplikasiPkl}
                                                                target="_blank"
                                                                rel="noopener noreferrer"
                                                                className="font-semibold text-sky-700 underline dark:text-sky-300"
                                                            >
                                                                Buka Aplikasi PKL ↗
                                                            </a>
                                                        ) : (
                                                            'Dikelola di Aplikasi PKL'
                                                        )
                                                    ) : slot.guru && slot.guru_id && onPilihGuru ? (
                                                        <button
                                                            type="button"
                                                            onClick={() => onPilihGuru(slot.guru_id!)}
                                                            title={`Lihat matriks jadwal mengajar ${slot.guru}`}
                                                            className="font-medium underline-offset-2 hover:underline"
                                                        >
                                                            {slot.guru}
                                                        </button>
                                                    ) : (
                                                        <span>{slot.guru ?? '-'}</span>
                                                    )}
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
        </div>
    );
}
