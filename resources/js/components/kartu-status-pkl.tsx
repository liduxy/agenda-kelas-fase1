import { Link, usePage } from '@inertiajs/react';
import { BriefcaseBusiness, ExternalLink, Settings2 } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import type { Auth } from '@/types';

type Props = {
    namaKelas: string;
    waliKelas?: string | null;
};

export function KartuStatusPkl({ namaKelas, waliKelas }: Props) {
    const { urlAplikasiPkl, auth } = usePage<{
        urlAplikasiPkl?: string | null;
        auth?: Auth | null;
    }>().props;

    return (
        <Card className="border-sky-200 bg-sky-50/40 dark:border-sky-900 dark:bg-sky-950/20">
            <CardHeader>
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2.5">
                        <div className="flex h-10 w-10 items-center justify-center rounded-lg bg-sky-600 text-white">
                            <BriefcaseBusiness className="h-5 w-5" />
                        </div>
                        <div>
                            <CardTitle className="text-lg">
                                Kelas {namaKelas} Sedang Melaksanakan PKL
                            </CardTitle>
                            <CardDescription>
                                Praktik Kerja Lapangan {waliKelas ? `• Wali Kelas: ${waliKelas}` : ''}
                            </CardDescription>
                        </div>
                    </div>
                    <Badge className="bg-sky-600 text-white hover:bg-sky-600">
                        Mode PKL Aktif
                    </Badge>
                </div>
            </CardHeader>
            <CardContent className="space-y-4 text-sm">
                <p className="text-muted-foreground leading-relaxed">
                    Selama masa <strong>Praktik Kerja Lapangan (PKL)</strong>, daftar hadir harian siswa, jurnal kegiatan industri, serta pembimbingan masing-masing siswa dikelola secara terpisah pada <strong>Sistem Aplikasi PKL</strong> (sehingga data pada Buku Agenda Kelas ini sengaja dikosongkan dan tidak menimbulkan tagihan absensi maupun agenda kosong).
                </p>

                <div className="flex flex-wrap items-center gap-2.5">
                    {urlAplikasiPkl ? (
                        <Button asChild>
                            <a href={urlAplikasiPkl} target="_blank" rel="noopener noreferrer">
                                <ExternalLink className="mr-1.5 h-4 w-4" />
                                Buka Sistem Aplikasi PKL
                            </a>
                        </Button>
                    ) : auth?.user?.akses_penuh ? (
                        <Button variant="outline" asChild>
                            <Link href="/pengaturan-akademik">
                                <Settings2 className="mr-1.5 h-4 w-4" />
                                Atur Tautan URL Aplikasi PKL
                            </Link>
                        </Button>
                    ) : (
                        <span className="text-xs text-muted-foreground italic">
                            Silakan akses portal Aplikasi PKL sekolah sesuai akun pembimbing/siswa masing-masing.
                        </span>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}
