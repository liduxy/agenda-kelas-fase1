import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
    jadwal: Array<{
        id: number;
        kelas: string;
        mata_pelajaran: string;
        kode_mapel: string;
        guru: string;
        nama_hari: string;
        pekan: 'ganjil' | 'genap';
        jam_ke_mulai: number;
        jam_ke_selesai: number;
        jumlah_jam: number;
    }>;
    daftarGuru: Array<{ id: number; kode_guru: string | null; nama: string; nip: string | null }>;
    hanyaDiriSendiri: boolean;
    filter: { guru_id: number | null; pekan: 'ganjil' | 'genap'; cari: string; pekan_hari_ini: string };
};

export default function JadwalGuruPage({ jadwal, daftarGuru, hanyaDiriSendiri, filter }: Props) {
    const [cari, setCari] = useState(filter.cari);

    const terapkanFilter = (patch: Record<string, string | number | null>) => {
        router.get(
            '/jadwal-guru',
            { guru_id: filter.guru_id ?? '', pekan: filter.pekan, cari, ...patch },
            { preserveState: true, replace: true },
        );
    };

    const totalJam = jadwal.reduce((acc, j) => acc + j.jumlah_jam, 0);

    return (
        <>
            <Head title="Jadwal Guru" />

            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="text-2xl font-bold">Jadwal Guru</h1>
                        <p className="text-sm text-muted-foreground">
                            {hanyaDiriSendiri
                                ? 'Jadwal mengajar Anda untuk Pekan Ganjil dan Pekan Genap'
                                : 'Jadwal mengajar guru per pekan ganjil & genap'}
                        </p>
                    </div>
                    <Badge variant="secondary" className="text-sm">
                        Total: {totalJam} JP / pekan {filter.pekan}
                    </Badge>
                </div>

                <Card>
                    <CardContent className="flex flex-wrap items-end gap-3 pt-6">
                        {!hanyaDiriSendiri && (
                            <div className="min-w-[240px]">
                                <Label>Pilih Guru</Label>
                                <select
                                    className="mt-1 flex h-9 w-full rounded-md border bg-background px-3 text-sm"
                                    value={filter.guru_id ?? ''}
                                    onChange={(e) => terapkanFilter({ guru_id: e.target.value })}
                                >
                                    <option value="">Semua Guru</option>
                                    {daftarGuru.map((g) => (
                                        <option key={g.id} value={g.id}>
                                            {g.kode_guru ? `[${g.kode_guru}] ` : ''}
                                            {g.nama}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        )}

                        <div>
                            <Label>Pekan</Label>
                            <div className="mt-1 flex gap-1">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant={filter.pekan === 'ganjil' ? 'default' : 'outline'}
                                    onClick={() => terapkanFilter({ pekan: 'ganjil' })}
                                >
                                    Pekan Ganjil
                                </Button>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant={filter.pekan === 'genap' ? 'default' : 'outline'}
                                    onClick={() => terapkanFilter({ pekan: 'genap' })}
                                >
                                    Pekan Genap
                                </Button>
                            </div>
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
                                placeholder="Cari kelas, mapel, kode, atau guru..."
                            />
                            <Button type="submit" variant="secondary">
                                <Search className="h-4 w-4" />
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="p-0 overflow-x-auto">
                        <table className="w-full text-sm">
                            <thead className="border-b bg-muted/50 text-left">
                                <tr>
                                    <th className="p-3">Hari</th>
                                    <th className="p-3">Jam ke-</th>
                                    <th className="p-3">Kelas</th>
                                    <th className="p-3">Mata Pelajaran</th>
                                    <th className="p-3">Guru</th>
                                    <th className="p-3">Beban</th>
                                </tr>
                            </thead>
                            <tbody>
                                {jadwal.length === 0 ? (
                                    <tr>
                                        <td colSpan={6} className="p-6 text-center text-muted-foreground">
                                            Tidak ada jadwal mengajar pada pekan ini.
                                        </td>
                                    </tr>
                                ) : (
                                    jadwal.map((j) => (
                                        <tr key={j.id} className="border-b last:border-0 hover:bg-muted/30">
                                            <td className="p-3 font-medium">{j.nama_hari}</td>
                                            <td className="p-3">{j.jam_ke_mulai} – {j.jam_ke_selesai}</td>
                                            <td className="p-3">{j.kelas}</td>
                                            <td className="p-3">
                                                {j.mata_pelajaran}{' '}
                                                <span className="text-xs text-muted-foreground">({j.kode_mapel})</span>
                                            </td>
                                            <td className="p-3">{j.guru}</td>
                                            <td className="p-3">{j.jumlah_jam} JP</td>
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

JadwalGuruPage.layout = {
    breadcrumbs: [{ title: 'Jadwal Guru', href: '/jadwal-guru' }],
};
