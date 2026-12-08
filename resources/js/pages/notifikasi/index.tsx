import { Head, Link, router } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type Props = {
    notifikasi: Array<{
        id: string;
        judul: string;
        pesan: string;
        tautan: string | null;
        jenis: string;
        dibaca: boolean;
        waktu: string;
    }>;
};

export default function NotifikasiPage({ notifikasi }: Props) {
    return (
        <>
            <Head title="Pemberitahuan" />

            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-bold">Pemberitahuan</h1>
                        <p className="text-sm text-muted-foreground">
                            Pengingat pemeriksaan akhir bulan, audit pengawas 3 bulanan, dan kolom agenda kosong
                        </p>
                    </div>
                    {notifikasi.some((n) => !n.dibaca) && (
                        <Button variant="outline" size="sm" onClick={() => router.post('/notifikasi/dibaca-semua')}>
                            <CheckCheck className="mr-1.5 h-4 w-4" /> Tandai Semua Dibaca
                        </Button>
                    )}
                </div>

                <Card>
                    <CardContent className="divide-y p-0">
                        {notifikasi.length === 0 ? (
                            <div className="flex flex-col items-center gap-2 p-10 text-sm text-muted-foreground">
                                <Bell className="h-8 w-8 opacity-40" />
                                <p>Belum ada pemberitahuan.</p>
                            </div>
                        ) : (
                            notifikasi.map((n) => (
                                <div
                                    key={n.id}
                                    className={`flex items-start justify-between gap-4 p-4 text-sm ${n.dibaca ? 'opacity-70' : 'bg-muted/30'}`}
                                >
                                    <div className="space-y-1">
                                        <div className="font-semibold">{n.judul}</div>
                                        <p className="text-muted-foreground">{n.pesan}</p>
                                        <div className="text-xs text-muted-foreground">{n.waktu}</div>
                                    </div>
                                    <div className="flex shrink-0 gap-2">
                                        {n.tautan && (
                                            <Button size="sm" variant="outline" asChild>
                                                <Link href={n.tautan}>Buka</Link>
                                            </Button>
                                        )}
                                        {!n.dibaca && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => router.post(`/notifikasi/${n.id}/dibaca`)}
                                            >
                                                Dibaca
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

NotifikasiPage.layout = {
    breadcrumbs: [{ title: 'Pemberitahuan', href: '/notifikasi' }],
};
