import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { CheckCircle2, Eye, History, MessageSquareText, Pencil, Plus, Search, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Auth } from '@/types';

type RiwayatItem = {
    oleh_id: number;
    oleh_nama: string;
    peran: string;
    aksi: string;
    waktu: string;
};

type AgendaItem = {
    id: number;
    tanggal: string;
    tanggal_label: string;
    kelas_id: number;
    kelas: string;
    mata_pelajaran_id: number;
    mata_pelajaran: string;
    guru_id: number | null;
    guru: string;
    paraf_guru_url: string | null;
    jam_ke_mulai: number;
    jam_ke_selesai: number;
    status: string;
    program_diklat: string | null;
    pokok_bahasan: string | null;
    jenis_tugas: string | null;
    tugas: string | null;
    diparaf_pada: string | null;
    catatan: string | null;
    catatan_wali_kelas: string | null;
    catatan_oleh_nama: string | null;
    catatan_pada_label: string | null;
    diisi_oleh_nama: string | null;
    diubah_oleh_nama: string | null;
    diubah_pada_label: string | null;
    riwayat_perubahan: RiwayatItem[];
    boleh_ubah: boolean;
};

type SlotItem = {
    id: number;
    kelas_id: number;
    kelas: string;
    mata_pelajaran_id: number;
    mata_pelajaran: string;
    guru_id: number | null;
    guru: string;
    jam_ke_mulai: number;
    jam_ke_selesai: number;
    sudah_diisi: boolean;
    ditandai_wali: boolean;
    status_saat_ini: string | null;
};

type Props = {
    daftarAgenda: { data: AgendaItem[]; links: Array<{ url: string | null; label: string; active: boolean }> };
    slotJadwal: SlotItem[];
    daftarKelas: Array<{ id: number; nama: string }>;
    daftarMapel: Array<{ id: number; kode: string; nama: string }>;
    daftarGuru: Array<{ id: number; kode_guru: string | null; nama: string }>;
    statusTanggal: { tanggal: string; label: string; pekan: string; keterangan: string | null };
    bolehInput: boolean;
    aksesPenuh: boolean;
    filter: { kelas_id: number | null; tanggal: string; cari: string };
};

export default function AgendaKelasPage({
    daftarAgenda,
    slotJadwal,
    daftarKelas,
    daftarMapel,
    daftarGuru,
    statusTanggal,
    bolehInput,
    aksesPenuh,
    filter,
}: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const adalahGuru = auth.user.peran === 'guru';
    const [cari, setCari] = useState(filter.cari);
    const [tampilForm, setTampilForm] = useState(false);
    const [editId, setEditId] = useState<number | null>(null);
    const [infoSlot, setInfoSlot] = useState<string | null>(null);

    const form = useForm({
        kelas_id: filter.kelas_id ? String(filter.kelas_id) : (daftarKelas[0] ? String(daftarKelas[0].id) : ''),
        jadwal_id: '',
        mata_pelajaran_id: '',
        guru_id: '',
        tanggal: statusTanggal.tanggal,
        jam_ke_mulai: '2',
        jam_ke_selesai: '4',
        status: 'terisi',
        program_diklat: '',
        pokok_bahasan: '',
        jenis_tugas: '',
        tugas: '',
        paraf_otomatis: true,
        catatan: '',
    });

    const isiDariSlot = (s: SlotItem) => {
        setEditId(null);
        setInfoSlot(
            s.ditandai_wali
                ? `Slot ${s.kelas} (Jam ${s.jam_ke_mulai}–${s.jam_ke_selesai}) sempat ditandai "${s.status_saat_ini?.replaceAll('_', ' ')}" oleh Wali Kelas. Silakan lengkapi materi atau tugas mandiri Anda.`
                : `Mengisi sesuai jadwal mengajar: Kelas ${s.kelas} • Jam ke-${s.jam_ke_mulai} s.d. ${s.jam_ke_selesai} • ${s.mata_pelajaran}`,
        );
        form.setData({
            ...form.data,
            kelas_id: String(s.kelas_id),
            jadwal_id: String(s.id),
            mata_pelajaran_id: String(s.mata_pelajaran_id),
            guru_id: s.guru_id ? String(s.guru_id) : '',
            tanggal: statusTanggal.tanggal,
            jam_ke_mulai: String(s.jam_ke_mulai),
            jam_ke_selesai: String(s.jam_ke_selesai),
            status: 'terisi',
            program_diklat: s.mata_pelajaran,
        });
        setTampilForm(true);
    };

    const mulaiEdit = (a: AgendaItem) => {
        setEditId(a.id);
        setInfoSlot(`Mengedit agenda Kelas ${a.kelas} (${a.tanggal_label})`);
        form.setData({
            ...form.data,
            kelas_id: String(a.kelas_id),
            jadwal_id: '',
            mata_pelajaran_id: String(a.mata_pelajaran_id),
            guru_id: a.guru_id ? String(a.guru_id) : '',
            tanggal: a.tanggal,
            jam_ke_mulai: String(a.jam_ke_mulai),
            jam_ke_selesai: String(a.jam_ke_selesai),
            status: a.status,
            program_diklat: a.program_diklat ?? '',
            pokok_bahasan: a.pokok_bahasan ?? '',
            jenis_tugas: a.jenis_tugas ?? '',
            tugas: a.tugas ?? '',
            paraf_otomatis: true,
            catatan: a.catatan ?? '',
        });
        setTampilForm(true);
    };

    const terapkanFilter = (patch: Record<string, string | number | null>) => {
        router.get(
            '/agenda-kelas',
            { kelas_id: filter.kelas_id ?? '', tanggal: filter.tanggal, cari, ...patch },
            { preserveState: true, replace: true },
        );
    };

    const submitAgenda = (e: FormEvent) => {
        e.preventDefault();
        if (editId !== null) {
            form.put(`/agenda-kelas/${editId}`, {
                onSuccess: () => {
                    setTampilForm(false);
                    setEditId(null);
                    setInfoSlot(null);
                },
            });
            return;
        }

        form.post('/agenda-kelas', {
            onSuccess: () => {
                setTampilForm(false);
                setInfoSlot(null);
                form.reset('pokok_bahasan', 'tugas', 'catatan', 'jadwal_id');
            },
        });
    };

    return (
        <>
            <Head title={adalahGuru ? 'Agenda Mengajar Saya' : 'Agenda Kelas'} />

            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold">
                            {adalahGuru ? 'Agenda Mengajar Saya' : 'Agenda Kelas'}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {adalahGuru
                                ? `Isi catatan kemajuan pembelajaran untuk jam mengajar Anda di semua kelas — ${statusTanggal.label} (Pekan ${statusTanggal.pekan})`
                                : `Catatan kemajuan pembelajaran — ${statusTanggal.label} (Pekan ${statusTanggal.pekan})`}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {auth.user.kelas_wali && (
                            <Button variant="outline" asChild>
                                <Link href="/agenda-perwalian">
                                    <Eye className="mr-1.5 h-4 w-4" /> Pantau Kelas Perwalian ({auth.user.kelas_wali.nama})
                                </Link>
                            </Button>
                        )}
                        {bolehInput && (!adalahGuru || daftarKelas.length > 0) && (
                            <Button
                                onClick={() => {
                                    setEditId(null);
                                    setInfoSlot(null);
                                    setTampilForm((v) => !v);
                                }}
                            >
                                <Plus className="mr-1 h-4 w-4" /> Isi Agenda Mengajar
                            </Button>
                        )}
                    </div>
                </div>

                {/* Filter & Pencarian semua kolom */}
                <Card>
                    <CardContent className="flex flex-wrap items-end gap-3 pt-6">
                        <div className="min-w-[180px]">
                            <Label>Filter Kelas</Label>
                            <select
                                className="mt-1 flex h-9 w-full rounded-md border bg-background px-3 text-sm"
                                value={filter.kelas_id ?? ''}
                                onChange={(e) => terapkanFilter({ kelas_id: e.target.value })}
                            >
                                <option value="">
                                    {adalahGuru ? 'Semua Kelas yang Saya Ajar' : 'Semua Kelas'}
                                </option>
                                {daftarKelas.map((k) => (
                                    <option key={k.id} value={k.id}>{k.nama}</option>
                                ))}
                            </select>
                        </div>
                        <div>
                            <Label>Tanggal</Label>
                            <Input
                                type="date"
                                className="mt-1"
                                value={filter.tanggal}
                                onChange={(e) => terapkanFilter({ tanggal: e.target.value })}
                            />
                        </div>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                terapkanFilter({ cari });
                            }}
                            className="flex flex-1 min-w-[220px] gap-2"
                        >
                            <Input
                                value={cari}
                                onChange={(e) => setCari(e.target.value)}
                                placeholder="Cari mapel, pokok bahasan, tugas, catatan wali, kelas..."
                            />
                            <Button type="submit" variant="secondary">
                                <Search className="h-4 w-4" />
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                {/* Slot jadwal mengajar hari itu */}
                {bolehInput && slotJadwal.length > 0 && (
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">
                                {adalahGuru
                                    ? `Jadwal Mengajar Anda (${statusTanggal.label})`
                                    : `Slot Jadwal (${statusTanggal.label})`}
                            </CardTitle>
                            <CardDescription>
                                Klik salah satu slot jadwal untuk langsung mengisi agenda mengajar pada jam tersebut
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="flex flex-wrap gap-2">
                            {slotJadwal.map((s) => (
                                <Button
                                    key={s.id}
                                    type="button"
                                    size="sm"
                                    variant={s.sudah_diisi ? 'secondary' : s.ditandai_wali ? 'destructive' : 'outline'}
                                    onClick={() => isiDariSlot(s)}
                                    className="gap-1.5"
                                >
                                    {s.sudah_diisi && <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" />}
                                    <span>
                                        {s.kelas} • Jam {s.jam_ke_mulai}–{s.jam_ke_selesai} ({s.mata_pelajaran})
                                        {aksesPenuh ? ` — ${s.guru}` : ''}
                                        {s.ditandai_wali ? ' [Belum Ada Materi]' : ''}
                                    </span>
                                </Button>
                            ))}
                        </CardContent>
                    </Card>
                )}

                {/* Form Input / Edit Agenda */}
                {tampilForm && bolehInput && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {editId !== null ? 'Edit Agenda Mengajar' : 'Formulir Agenda Mengajar'}
                            </CardTitle>
                            {infoSlot && <CardDescription>{infoSlot}</CardDescription>}
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={submitAgenda} className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                                {editId === null && (
                                    <>
                                        <div>
                                            <Label>Tanggal</Label>
                                            <Input
                                                type="date"
                                                value={form.data.tanggal}
                                                onChange={(e) => form.setData('tanggal', e.target.value)}
                                                required
                                                disabled={Boolean(form.data.jadwal_id)}
                                            />
                                        </div>
                                        <div>
                                            <Label>Kelas</Label>
                                            <select
                                                className="mt-1 flex h-9 w-full rounded-md border bg-background px-3 text-sm"
                                                value={form.data.kelas_id}
                                                onChange={(e) => form.setData('kelas_id', e.target.value)}
                                                required
                                                disabled={Boolean(form.data.jadwal_id)}
                                            >
                                                <option value="">-- Pilih Kelas --</option>
                                                {daftarKelas.map((k) => (
                                                    <option key={k.id} value={k.id}>{k.nama}</option>
                                                ))}
                                            </select>
                                        </div>
                                        <div>
                                            <Label>Mata Pelajaran</Label>
                                            <select
                                                className="mt-1 flex h-9 w-full rounded-md border bg-background px-3 text-sm"
                                                value={form.data.mata_pelajaran_id}
                                                onChange={(e) => form.setData('mata_pelajaran_id', e.target.value)}
                                                required
                                                disabled={Boolean(form.data.jadwal_id)}
                                            >
                                                <option value="">-- Pilih Mapel --</option>
                                                {daftarMapel.map((m) => (
                                                    <option key={m.id} value={m.id}>{m.kode} — {m.nama}</option>
                                                ))}
                                            </select>
                                        </div>
                                    </>
                                )}
                                <div className="grid grid-cols-2 gap-2">
                                    <div>
                                        <Label>Jam ke- Mulai</Label>
                                        <Input
                                            type="number"
                                            min={1}
                                            max={12}
                                            value={form.data.jam_ke_mulai}
                                            onChange={(e) => form.setData('jam_ke_mulai', e.target.value)}
                                            required
                                        />
                                    </div>
                                    <div>
                                        <Label>Jam ke- Selesai</Label>
                                        <Input
                                            type="number"
                                            min={1}
                                            max={12}
                                            value={form.data.jam_ke_selesai}
                                            onChange={(e) => form.setData('jam_ke_selesai', e.target.value)}
                                            required
                                        />
                                    </div>
                                </div>
                                <div>
                                    <Label>Status Pelaksanaan</Label>
                                    <select
                                        className="mt-1 flex h-9 w-full rounded-md border bg-background px-3 text-sm"
                                        value={form.data.status}
                                        onChange={(e) => form.setData('status', e.target.value)}
                                    >
                                        <option value="terisi">Hadir Mengajar (PBM Normal)</option>
                                        <option value="tugas_mandiri">Berhalangan — Tugas Mandiri</option>
                                        {aksesPenuh && (
                                            <>
                                                <option value="guru_tidak_hadir">Guru Tidak Hadir</option>
                                                <option value="kegiatan_sekolah">Kegiatan Sekolah</option>
                                            </>
                                        )}
                                    </select>
                                </div>
                                {aksesPenuh && editId === null && !form.data.jadwal_id && (
                                    <div>
                                        <Label>Guru Pengampu (Khusus Akses Penuh / Audit)</Label>
                                        <select
                                            className="mt-1 flex h-9 w-full rounded-md border bg-background px-3 text-sm"
                                            value={form.data.guru_id}
                                            onChange={(e) => form.setData('guru_id', e.target.value)}
                                        >
                                            <option value="">-- Pilih Guru --</option>
                                            {daftarGuru.map((g) => (
                                                <option key={g.id} value={g.id}>{g.nama}</option>
                                            ))}
                                        </select>
                                    </div>
                                )}
                                <div className="md:col-span-2 lg:col-span-3">
                                    <Label>Program Diklat / Bahan Ajar</Label>
                                    <Input
                                        value={form.data.program_diklat}
                                        onChange={(e) => form.setData('program_diklat', e.target.value)}
                                        placeholder="Contoh: PPLG — Pemrograman Web"
                                    />
                                </div>
                                <div className="md:col-span-2 lg:col-span-3">
                                    <Label>Pokok Bahasan / Bahan Ajar *</Label>
                                    <textarea
                                        className="mt-1 flex min-h-[70px] w-full rounded-md border bg-background px-3 py-2 text-sm"
                                        value={form.data.pokok_bahasan}
                                        onChange={(e) => form.setData('pokok_bahasan', e.target.value)}
                                        placeholder="Tuliskan materi atau pokok bahasan yang diajarkan..."
                                        required={form.data.status === 'terisi' || form.data.status === 'tugas_mandiri'}
                                    />
                                </div>
                                <div>
                                    <Label>Jenis Tugas (opsional)</Label>
                                    <select
                                        className="mt-1 flex h-9 w-full rounded-md border bg-background px-3 text-sm"
                                        value={form.data.jenis_tugas}
                                        onChange={(e) => form.setData('jenis_tugas', e.target.value)}
                                    >
                                        <option value="">Tidak ada tugas (full materi)</option>
                                        <option value="individu">Tugas Individu</option>
                                        <option value="kelompok">Tugas Kelompok</option>
                                    </select>
                                </div>
                                <div className="md:col-span-2">
                                    <Label>Rincian Tugas (opsional)</Label>
                                    <Input
                                        value={form.data.tugas}
                                        onChange={(e) => form.setData('tugas', e.target.value)}
                                        placeholder="Kosongkan jika hanya materi"
                                    />
                                </div>
                                <div className="md:col-span-2 lg:col-span-3">
                                    <Label>Keterangan Tambahan (opsional)</Label>
                                    <Input
                                        value={form.data.catatan}
                                        onChange={(e) => form.setData('catatan', e.target.value)}
                                        placeholder="Mis. alasan berhalangan atau catatan kelas"
                                    />
                                </div>
                                {editId === null && (
                                    <div className="flex items-center gap-2 md:col-span-2">
                                        <input
                                            id="paraf_otomatis"
                                            type="checkbox"
                                            checked={form.data.paraf_otomatis}
                                            onChange={(e) => form.setData('paraf_otomatis', e.target.checked)}
                                        />
                                        <Label htmlFor="paraf_otomatis">
                                            Bubuhkan paraf digital otomatis dari profil saya
                                        </Label>
                                    </div>
                                )}
                                <div className="flex justify-end gap-2 md:col-span-2 lg:col-span-3">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            setTampilForm(false);
                                            setEditId(null);
                                        }}
                                    >
                                        Batal
                                    </Button>
                                    <Button type="submit" disabled={form.processing}>
                                        {editId !== null ? 'Simpan Perubahan' : 'Simpan Agenda'}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                {/* Tabel Agenda */}
                <Card>
                    <CardContent className="p-0 overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/50 text-left">
                                <tr>
                                    <th className="p-3">Tanggal</th>
                                    <th className="p-3">Kelas & Jam</th>
                                    <th className="p-3">Prog. Diklat / Mapel</th>
                                    <th className="p-3">Pokok Bahasan & Tugas</th>
                                    <th className="p-3">Catatan Mentoring / Audit</th>
                                    <th className="p-3">Guru & Paraf</th>
                                    <th className="p-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                {daftarAgenda.data.length === 0 ? (
                                    <tr>
                                        <td colSpan={7} className="p-6 text-center text-muted-foreground">
                                            Belum ada catatan agenda mengajar.
                                        </td>
                                    </tr>
                                ) : (
                                    daftarAgenda.data.map((a) => (
                                        <tr key={a.id} className="border-b last:border-0 hover:bg-muted/30">
                                            <td className="p-3 whitespace-nowrap">{a.tanggal_label}</td>
                                            <td className="p-3 whitespace-nowrap">
                                                <div className="font-medium">{a.kelas}</div>
                                                <div className="text-xs text-muted-foreground">
                                                    Jam ke-{a.jam_ke_mulai}–{a.jam_ke_selesai}
                                                </div>
                                            </td>
                                            <td className="p-3">
                                                <div className="font-medium">{a.program_diklat || a.mata_pelajaran}</div>
                                                <Badge
                                                    variant={a.status === 'terisi' ? 'secondary' : a.status === 'tugas_mandiri' ? 'outline' : 'destructive'}
                                                    className="mt-1 text-[11px] capitalize"
                                                >
                                                    {a.status.replaceAll('_', ' ')}
                                                </Badge>
                                            </td>
                                            <td className="p-3 max-w-xs space-y-1">
                                                <div>{a.pokok_bahasan || <span className="text-destructive italic">Belum diisi guru pengampu</span>}</div>
                                                {a.tugas && (
                                                    <div className="text-xs text-muted-foreground">
                                                        {a.jenis_tugas && <strong className="capitalize">[{a.jenis_tugas}] </strong>}
                                                        {a.tugas}
                                                    </div>
                                                )}
                                                {a.catatan && (
                                                    <div className="text-xs text-muted-foreground italic">Ket: {a.catatan}</div>
                                                )}
                                            </td>
                                            <td className="p-3 max-w-xs space-y-1 text-xs">
                                                {a.catatan_wali_kelas ? (
                                                    <div className="rounded border border-amber-200 bg-amber-50/70 p-2 dark:border-amber-900 dark:bg-amber-950/30">
                                                        <div className="flex items-center gap-1 font-semibold text-amber-900 dark:text-amber-200">
                                                            <MessageSquareText className="h-3 w-3" />
                                                            Catatan {a.catatan_oleh_nama ?? 'Wali Kelas'}:
                                                        </div>
                                                        <div className="mt-0.5">{a.catatan_wali_kelas}</div>
                                                    </div>
                                                ) : (
                                                    <span className="text-muted-foreground">-</span>
                                                )}
                                                {a.diubah_oleh_nama && (
                                                    <div className="flex items-center gap-1 text-[11px] text-muted-foreground">
                                                        <History className="h-3 w-3" />
                                                        Diubah oleh {a.diubah_oleh_nama} ({a.diubah_pada_label})
                                                    </div>
                                                )}
                                            </td>
                                            <td className="p-3">
                                                <div>{a.guru}</div>
                                                {a.paraf_guru_url ? (
                                                    <img src={a.paraf_guru_url} alt="Paraf" className="mt-1 max-h-7 object-contain" />
                                                ) : a.diparaf_pada ? (
                                                    <span className="text-xs text-emerald-600">Terparaf digital</span>
                                                ) : (
                                                    <span className="text-xs text-muted-foreground">Belum diparaf</span>
                                                )}
                                            </td>
                                            <td className="p-3 text-right">
                                                {a.boleh_ubah && (
                                                    <div className="flex justify-end gap-1">
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            title="Edit agenda"
                                                            onClick={() => mulaiEdit(a)}
                                                        >
                                                            <Pencil className="h-4 w-4" />
                                                        </Button>
                                                        <Button
                                                            size="icon"
                                                            variant="ghost"
                                                            title="Hapus agenda"
                                                            onClick={() => {
                                                                if (confirm('Hapus catatan agenda ini?')) {
                                                                    router.delete(`/agenda-kelas/${a.id}`);
                                                                }
                                                            }}
                                                        >
                                                            <Trash2 className="h-4 w-4 text-destructive" />
                                                        </Button>
                                                    </div>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

AgendaKelasPage.layout = {
    breadcrumbs: [{ title: 'Agenda Mengajar', href: '/agenda-kelas' }],
};
