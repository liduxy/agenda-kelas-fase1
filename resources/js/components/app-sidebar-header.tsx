import { Link, usePage } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { NotifikasiMenu } from '@/components/notifikasi-menu';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem as BreadcrumbItemType, SemesterAktif } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { semesterAktif } = usePage<{ semesterAktif?: SemesterAktif | null }>().props;
    const pekan = semesterAktif?.pekan_hari_ini;

    return (
        <header className="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/50 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4">
            <div className="flex min-w-0 items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            <div className="ml-auto flex items-center gap-2">
                {pekan && (
                    <Badge
                        variant={pekan === 'libur' ? 'secondary' : 'outline'}
                        className="hidden sm:inline-flex text-xs font-medium"
                    >
                        {pekan === 'libur' ? 'Hari Libur' : `Pekan ${pekan.toUpperCase()}`}
                    </Badge>
                )}
                <Button variant="ghost" size="sm" className="hidden md:inline-flex text-xs" asChild>
                    <Link href="/">
                        <CalendarDays className="mr-1.5 h-3.5 w-3.5" />
                        Jadwal aSc
                    </Link>
                </Button>
                <NotifikasiMenu />
            </div>
        </header>
    );
}
