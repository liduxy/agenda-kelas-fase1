import { Link, router, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowRight,
    Bell,
    BellRing,
    CheckCheck,
    CheckCircle2,
    ClipboardEdit,
    Info,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { Auth, NotifikasiRingkas } from '@/types';

export function NotifikasiMenu() {
    const { auth } = usePage<{ auth?: Auth | null }>().props;
    const user = auth?.user;

    if (!user) {
        return null;
    }

    const belumDibaca = user.notifikasi_belum_dibaca ?? 0;
    const daftar: NotifikasiRingkas[] = user.notifikasi_terbaru ?? [];
    const adaPesanDbBelumDibaca = daftar.some((n) => !n.wajib && !n.dibaca);

    const klikItem = (n: NotifikasiRingkas) => {
        // Item tanggungan wajib ("belum mengisi") langsung mengarah ke halaman pengisian,
        // dan akan otomatis hilang setelah agenda/absensinya diisi.
        if (n.wajib) {
            if (n.tautan) {
                router.visit(n.tautan);
            }
            return;
        }

        if (!n.dibaca) {
            router.post(
                `/notifikasi/${n.id}/dibaca`,
                { buka: Boolean(n.tautan) },
                { preserveScroll: !n.tautan },
            );
            return;
        }
        if (n.tautan) {
            router.visit(n.tautan);
        }
    };

    const tandaiSemua = () => {
        router.post('/notifikasi/dibaca-semua', {}, { preserveScroll: true });
    };

    const ikonJenis = (n: NotifikasiRingkas) => {
        if (n.wajib) {
            return (
                <div className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-700 dark:bg-red-950/60 dark:text-red-300">
                    <ClipboardEdit className="h-4 w-4" />
                </div>
            );
        }
        if (n.jenis === 'peringatan' || n.jenis === 'audit') {
            return (
                <div className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300">
                    <AlertTriangle className="h-4 w-4" />
                </div>
            );
        }
        if (!n.dibaca) {
            return (
                <div className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                    <BellRing className="h-4 w-4" />
                </div>
            );
        }
        return (
            <div className="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <Info className="h-4 w-4" />
            </div>
        );
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="relative h-9 w-9 rounded-full"
                    aria-label="Pemberitahuan"
                    title="Pemberitahuan & Tanggungan Belum Mengisi"
                >
                    <Bell className={`h-5 w-5 ${belumDibaca > 0 ? 'text-foreground' : 'text-muted-foreground'}`} />
                    {belumDibaca > 0 && (
                        <span className="absolute -top-0.5 -right-0.5 flex min-w-[18px] items-center justify-center rounded-full bg-destructive px-1 py-0.5 text-[10px] leading-none font-bold text-white shadow-sm ring-2 ring-background">
                            {belumDibaca > 99 ? '99+' : belumDibaca}
                        </span>
                    )}
                </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent align="end" className="w-80 p-0 sm:w-96">
                <div className="flex items-center justify-between px-4 py-3">
                    <div className="flex items-center gap-2">
                        <span className="text-sm font-semibold">Pemberitahuan</span>
                        {belumDibaca > 0 && (
                            <Badge variant="destructive" className="px-1.5 py-0 text-[10px]">
                                {belumDibaca} tanggungan
                            </Badge>
                        )}
                    </div>
                    {adaPesanDbBelumDibaca && (
                        <button
                            type="button"
                            onClick={tandaiSemua}
                            className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                        >
                            <CheckCheck className="h-3.5 w-3.5" />
                            Baca pesan
                        </button>
                    )}
                </div>

                <DropdownMenuSeparator className="m-0" />

                <div className="max-h-[380px] divide-y overflow-y-auto">
                    {daftar.length === 0 ? (
                        <div className="flex flex-col items-center justify-center gap-2 px-4 py-8 text-center text-xs text-muted-foreground">
                            <CheckCircle2 className="h-7 w-7 text-emerald-600 opacity-80" />
                            <p className="font-medium text-foreground">Semua kewajiban sudah terisi!</p>
                            <p>Tidak ada agenda atau absensi yang tertunda.</p>
                        </div>
                    ) : (
                        daftar.map((n) => (
                            <button
                                key={n.id}
                                type="button"
                                onClick={() => klikItem(n)}
                                className={`flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-muted/60 ${
                                    n.wajib
                                        ? 'bg-red-50/50 dark:bg-red-950/20'
                                        : !n.dibaca
                                          ? 'bg-primary/[0.04]'
                                          : ''
                                }`}
                            >
                                {ikonJenis(n)}
                                <div className="min-w-0 flex-1 space-y-0.5">
                                    <div className="flex items-start justify-between gap-2">
                                        <p
                                            className={`truncate text-xs ${
                                                !n.dibaca ? 'font-semibold text-foreground' : 'font-medium text-muted-foreground'
                                            }`}
                                        >
                                            {n.judul}
                                        </p>
                                        {n.wajib ? (
                                            <span className="shrink-0 rounded bg-destructive/15 px-1.5 py-0.5 text-[10px] font-semibold text-destructive">
                                                Isi
                                            </span>
                                        ) : (
                                            !n.dibaca && (
                                                <span
                                                    className="mt-1 h-2 w-2 shrink-0 rounded-full bg-primary"
                                                    title="Belum dibaca"
                                                />
                                            )
                                        )}
                                    </div>
                                    <p className="line-clamp-2 text-xs text-muted-foreground">
                                        {n.pesan}
                                    </p>
                                    {n.waktu && (
                                        <p className="text-[11px] text-muted-foreground/80">{n.waktu}</p>
                                    )}
                                </div>
                            </button>
                        ))
                    )}
                </div>

                <DropdownMenuSeparator className="m-0" />

                <div className="p-2">
                    <Button variant="ghost" size="sm" className="w-full justify-center text-xs" asChild>
                        <Link href="/notifikasi">
                            Lihat Semua Tanggungan & Pemberitahuan
                            <ArrowRight className="ml-1.5 h-3.5 w-3.5" />
                        </Link>
                    </Button>
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
