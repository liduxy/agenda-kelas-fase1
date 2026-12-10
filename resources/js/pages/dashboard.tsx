import { Head, Link, usePage } from '@inertiajs/react';
import { AlertTriangle, BookOpenCheck, CalendarDays, CheckCircle2, ClipboardCheck, GraduationCap, Users } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import type { Auth } from '@/types';

type Props = {
    hariIni: {
        tanggal: string;
        tanggal_iso: string;
        hari: string;
        pekan: 'ganjil' | 'genap' | 'libur';
        keterangan: string | null;
    };
    statistik: {
        total_kelas: number;
        total_guru: number;
        total_siswa: number;
        agenda_bulan_ini: number;
        absensi_hari_ini: number;
    };
    jadwalHariIni: Array<{
        id: number;
        kelas: string;
        kelas_id: number;
        mata_pelajaran: string;
        guru: string;
        jam_ke_mulai: number;
        jam_ke_selesai: number;
        sudah_diisi: boolean;
    }>;
    pengingat: {
        pengingat_bulanan: boolean;
        pengingat_triwulan: boolean;
        pesan_bulanan: string | null;
        pesan_triwulan: string | null;
    };
    agendaKosongWali: Array<{
        tanggal: string;
        hari: string;
        jam_ke_mulai: number;
        jam_ke_selesai: number;
        mata_pelajaran: string;
        guru: string;
    }>;
    kelasWali: { id: number; nama: string } | null;
};

export default function Dashboard({
    hariIni,
    statistik,
    jadwalHariIni,
    pengingat,
    agendaKosongWali,
    kelasWali,
}: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title="Beranda — Agenda Kelas SMKN 1 Kawali" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">
                            Selamat datang, {auth.user.nama}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {hariIni.tanggal} &bull; Peran: {auth.user.peran_label}
                            {kelasWali ? ` • Wali Kelas ${kelasWali.nama}` : ''}
                            {auth.user.kelas_siswa ? ` • Kelas ${auth.user.kelas_siswa.nama}` : ''}
                        </p>
                    </div>
                    <Badge variant={hariIni.pekan === 'libur' ? 'secondary' : 'default'} className="px-3 py-1 text-sm">
                        {hariIni.pekan === 'libur'
                            ? `Libur (${hariIni.keterangan ?? 'Akhir Pekan'})`
                            : `Pekan ${hariIni.pekan.toUpperCase()}`}
                    </Badge>
                </div>

                {(pengingat.pengingat_bulanan || pengingat.pengingat_triwulan) && (
                    <div className="space-y-2">
                        {pengingat.pesan_bulanan && (
                            <div className="flex items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                                <div className="flex items-center gap-2">
                                    <AlertTriangle className="h-4 w-4 shrink-0" />
                                    <span>{pengingat.pesan_bulanan}</span>
                                </div>
                                <Button size="sm" variant="outline" asChild>
                                    <Link href="/rekap">Buka Rekap</Link>
                                </Button>
                            </div>
                        )}
                        {pengingat.pesan_triwulan && (
                            <div className="flex items-center justify-between gap-3 rounded-lg border border-red-300 bg-red-50 p-3 text-sm text-red-900 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200">
                                <div className="flex items-center gap-2">
                                    <AlertTriangle className="h-4 w-4 shrink-0" />
                                    <span>{pengingat.pesan_triwulan}</span>
                                </div>
                                <Button size="sm" variant="outline" asChild>
                                    <Link href="/rekap?rentang=triwulan">Rekap 3 Bulan</Link>
                                </Button>
                            </div>
                        )}
                    </div>
                )}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">Total Kelas</CardTitle>
                            <GraduationCap className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{statistik.total_kelas}</div>
                            <p className="text-xs text-muted-foreground">Rombongan belajar aktif</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">Total Guru</CardTitle>
                            <Users className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{statistik.total_guru}</div>
                            <p className="text-xs text-muted-foreground">Pendidik terdaftar</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">Agenda Bulan Ini</CardTitle>
                            <BookOpenCheck className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{statistik.agenda_bulan_ini}</div>
                            <p className="text-xs text-muted-foreground">Catatan kemajuan tercatat</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-sm font-medium">Absensi Hari Ini</CardTitle>
                            <ClipboardCheck className="h-4 w-4 text-muted-foreground" />
                        </CardHeader>
                        <CardContent>
                            <div className="text-2xl font-bold">{statistik.absensi_hari_ini}</div>
                            <p className="text-xs text-muted-foreground">Kelas sudah input daftar hadir</p>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <CalendarDays className="h-4 w-4" />
                                    Jadwal Hari Ini ({hariIni.hari})
                                </CardTitle>
                                <CardDescription>
                                    Menampilkan jadwal sesuai pekan aktif ({hariIni.pekan})
                                </CardDescription>
                            </div>
                            <Button size="sm" variant="outline" asChild>
                                <Link href="/agenda-kelas">Isi Agenda</Link>
                            </Button>
                        </CardHeader>
                        <CardContent>
                            {jadwalHariIni.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Tidak ada jadwal PBM hari ini.
                                </p>
                            ) : (
                                <div className="space-y-2">
                                    {jadwalHariIni.map((j) => (
                                        <div
                                            key={j.id}
                                            className="flex items-center justify-between rounded-lg border p-3 text-sm"
                                        >
                                            <div>
                                                <div className="font-medium">
                                                    Jam ke-{j.jam_ke_mulai}–{j.jam_ke_selesai} &bull; {j.mata_pelajaran}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    Kelas {j.kelas} &bull; {j.guru}
                                                </div>
                                            </div>
                                            {j.sudah_diisi ? (
                                                <Badge variant="secondary" className="gap-1 text-emerald-700">
                                                    <CheckCircle2 className="h-3 w-3" /> Terisi
                                                </Badge>
                                            ) : (
                                                <Badge variant="outline">Belum diisi</Badge>
                                            )}
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>
                                {kelasWali
                                    ? `Kolom Agenda Kosong — ${kelasWali.nama}`
                                    : 'Pintasan Cepat'}
                            </CardTitle>
                            <CardDescription>
                                {kelasWali
                                    ? 'Slot jadwal bulan ini yang belum memiliki catatan agenda'
                                    : 'Akses langsung fitur utama Buku Administrasi Kelas'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {kelasWali ? (
                                agendaKosongWali.length === 0 ? (
                                    <p className="text-sm text-emerald-700">
                                        Semua slot jadwal kelas {kelasWali.nama} bulan ini sudah terisi.
                                    </p>
                                ) : (
                                    <div className="space-y-2">
                                        {agendaKosongWali.map((k, idx) => (
                                            <div
                                                key={idx}
                                                className="flex items-center justify-between rounded-lg border border-amber-200 bg-amber-50/50 p-2.5 text-sm dark:border-amber-900 dark:bg-amber-950/20"
                                            >
                                                <div>
                                                    <div className="font-medium">
                                                        {k.hari}, {k.tanggal} (Jam {k.jam_ke_mulai}–{k.jam_ke_selesai})
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {k.mata_pelajaran} &bull; {k.guru}
                                                    </div>
                                                </div>
                                                <Button size="sm" variant="outline" asChild>
                                                    <Link href={`/agenda-perwalian?kelas_id=${kelasWali.id}&tanggal=${k.tanggal}`}>
                                                        Pantau
                                                    </Link>
                                                </Button>
                                            </div>
                                        ))}
                                    </div>
                                )
                            ) : (
                                <div className="grid grid-cols-2 gap-3">
                                    <Button variant="outline" className="justify-start" asChild>
                                        <Link href="/jadwal-kelas">Jadwal Kelas</Link>
                                    </Button>
                                    <Button variant="outline" className="justify-start" asChild>
                                        <Link href="/jadwal-guru">Jadwal Guru</Link>
                                    </Button>
                                    <Button variant="outline" className="justify-start" asChild>
                                        <Link href="/agenda-kelas">Agenda Kelas</Link>
                                    </Button>
                                    <Button variant="outline" className="justify-start" asChild>
                                        <Link href="/absensi-siswa">Absensi Siswa</Link>
                                    </Button>
                                    {(auth.user.akses_penuh || auth.user.peran === 'siswa') && (
                                        <Button variant="outline" className="justify-start" asChild>
                                            <Link href="/rekap">
                                                {auth.user.peran === 'siswa' ? 'Rekap Kelas' : 'Rekap & Cetak PDF'}
                                            </Link>
                                        </Button>
                                    )}
                                    <Button variant="outline" className="justify-start" asChild>
                                        <Link href="/chatbot">Asisten Chatbot</Link>
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Beranda', href: '/dashboard' }],
};
