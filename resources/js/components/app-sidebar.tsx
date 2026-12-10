import { Link, usePage } from '@inertiajs/react';
import {
    Bell,
    BookOpenCheck,
    Bot,
    CalendarClock,
    CalendarDays,
    ClipboardCheck,
    Eye,
    FileSpreadsheet,
    GraduationCap,
    History,
    LayoutGrid,
    Settings2,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { Auth, NavItem, SemesterAktif } from '@/types';

type SharedProps = {
    auth: Auth;
    semesterAktif?: SemesterAktif | null;
};

export function AppSidebar() {
    const { auth, semesterAktif } = usePage<SharedProps>().props;
    const user = auth?.user;
    const bukanSiswa = user && user.peran !== 'siswa';
    const aksesPenuh = Boolean(user?.akses_penuh);
    const punyaPerwalian = Boolean(user?.kelas_wali) || aksesPenuh;

    const labelAgenda = user?.peran === 'guru' ? 'Agenda Mengajar' : 'Agenda Kelas';

    const navUtama: NavItem[] = [
        { title: 'Beranda', href: '/dashboard', icon: LayoutGrid },
        { title: 'Jadwal Kelas', href: '/jadwal-kelas', icon: CalendarDays },
        { title: 'Jadwal Guru', href: '/jadwal-guru', icon: CalendarClock },
        { title: labelAgenda, href: '/agenda-kelas', icon: BookOpenCheck },
    ];

    if (punyaPerwalian) {
        navUtama.push({
            title: user?.kelas_wali
                ? `Agenda Perwalian (${user.kelas_wali.nama})`
                : 'Agenda Perwalian',
            href: '/agenda-perwalian',
            icon: Eye,
        });
    }

    navUtama.push({ title: 'Absensi Siswa', href: '/absensi-siswa', icon: ClipboardCheck });

    if (punyaPerwalian || user?.peran === 'siswa') {
        navUtama.push({
            title: user?.peran === 'siswa' ? 'Rekap Kelas' : 'Rekap Wali Kelas',
            href: '/rekap',
            icon: FileSpreadsheet,
        });
    }

    navUtama.push(
        {
            title:
                user?.notifikasi_belum_dibaca > 0
                    ? `Pemberitahuan (${user.notifikasi_belum_dibaca})`
                    : 'Pemberitahuan',
            href: '/notifikasi',
            icon: Bell,
        },
        { title: 'Asisten Chatbot', href: '/chatbot', icon: Bot },
    );

    if (bukanSiswa) {
        navUtama.push(
            { title: 'Data Guru', href: '/data-guru', icon: Users },
            { title: 'Data Kelas', href: '/data-kelas', icon: GraduationCap },
            { title: 'Aktivitas Login', href: '/aktivitas-login', icon: History },
        );
    }

    if (aksesPenuh) {
        navUtama.push({
            title: 'Pengaturan Akademik',
            href: '/pengaturan-akademik',
            icon: Settings2,
        });
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                {semesterAktif && (
                    <div className="px-2 pb-1 text-xs text-muted-foreground group-data-[collapsible=icon]:hidden">
                        {semesterAktif.label}
                    </div>
                )}
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navUtama} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
