import { Link, usePage } from '@inertiajs/react';
import { ChevronsUpDown, ExternalLink, Menu, X } from 'lucide-react';
import type { ReactNode } from 'react';
import { useEffect, useState } from 'react';
import AdminNavigation from '@/components/admin-navigation';
import BrandMark from '@/components/brand-mark';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { UserMenuContent } from '@/components/user-menu-content';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useInitials } from '@/hooks/use-initials';
import { activeAdminNavigationItem } from '@/lib/admin-navigation';
import { home } from '@/routes';
import { dashboard } from '@/routes/admin';

type AdminLayoutProps = {
    children: ReactNode;
};

/**
 * Dedicated authenticated admin shell: fixed desktop sidebar, sticky topbar,
 * mobile navigation overlay, and account menu.
 */
export default function AdminLayout({ children }: AdminLayoutProps) {
    const { auth, name } = usePage().props;
    const { currentUrl } = useCurrentUrl();
    const getInitials = useInitials();
    const [mobileNavigationOpen, setMobileNavigationOpen] = useState(false);

    const user = auth.user;
    const activeItem = activeAdminNavigationItem(currentUrl);
    const pagePath = currentUrl.split('?')[0].split('#')[0] || '/admin';

    // Close the overlay after every Inertia navigation, including back/forward.
    useEffect(() => {
        setMobileNavigationOpen(false);
    }, [currentUrl]);

    return (
        <div className="min-h-svh bg-surface">
            <a
                href="#admin-main-content"
                className="sr-only rounded-full bg-brand px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:outline-none focus-visible:ring-3 focus-visible:ring-brand/40"
            >
                Lompat ke konten utama
            </a>

            <aside
                aria-label="Sidebar admin"
                className="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col border-r border-slate-200/80 bg-white lg:flex"
            >
                <div className="flex items-center gap-3 px-6 py-6">
                    <BrandMark decorative className="size-10 shrink-0" />
                    <div className="min-w-0">
                        <p className="truncate font-display text-sm font-bold text-slate-900">
                            {name}
                        </p>
                        <p className="text-[10px] font-semibold tracking-wider text-brand uppercase">
                            Panel Administrator
                        </p>
                    </div>
                </div>

                <div className="flex-1 overflow-y-auto px-4 pb-6">
                    <AdminNavigation />
                </div>

                <div className="border-t border-slate-100 p-4">
                    <Button
                        asChild
                        variant="outline"
                        className="h-auto min-h-11 w-full justify-start rounded-2xl border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-700"
                    >
                        <Link href={home()}>
                            <ExternalLink
                                className="size-4"
                                aria-hidden="true"
                            />
                            Buka Website Publik
                        </Link>
                    </Button>
                </div>
            </aside>

            <div className="flex min-h-svh min-w-0 flex-col lg:pl-72">
                <header className="sticky top-0 z-30 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
                    <div className="flex min-w-0 items-center gap-3">
                        <Sheet
                            open={mobileNavigationOpen}
                            onOpenChange={setMobileNavigationOpen}
                        >
                            <SheetTrigger asChild>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    className="rounded-full text-slate-700 lg:hidden"
                                    aria-label="Buka menu navigasi admin"
                                    data-test="admin-mobile-menu-trigger"
                                >
                                    <Menu
                                        className="size-5"
                                        aria-hidden="true"
                                    />
                                </Button>
                            </SheetTrigger>

                            <SheetContent
                                side="left"
                                showCloseButton={false}
                                className="w-72 max-w-[85vw] gap-0 border-slate-200 p-0"
                            >
                                <SheetTitle className="sr-only">
                                    Navigasi Admin
                                </SheetTitle>
                                <SheetDescription className="sr-only">
                                    Menu utama panel administrator. Tekan Escape
                                    untuk menutup.
                                </SheetDescription>

                                <div className="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
                                    <div className="flex min-w-0 items-center gap-3">
                                        <BrandMark
                                            decorative
                                            className="size-9 shrink-0"
                                        />
                                        <div className="min-w-0">
                                            <p className="truncate font-display text-sm font-bold text-slate-900">
                                                {name}
                                            </p>
                                            <p className="text-[10px] font-semibold tracking-wider text-brand uppercase">
                                                Panel Administrator
                                            </p>
                                        </div>
                                    </div>
                                    <SheetClose asChild>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            className="shrink-0 rounded-full text-slate-500"
                                            aria-label="Tutup menu navigasi admin"
                                        >
                                            <X
                                                className="size-5"
                                                aria-hidden="true"
                                            />
                                        </Button>
                                    </SheetClose>
                                </div>

                                <div className="flex-1 overflow-y-auto px-4 py-5">
                                    <AdminNavigation
                                        onNavigate={() =>
                                            setMobileNavigationOpen(false)
                                        }
                                    />
                                </div>

                                <div className="border-t border-slate-100 p-4">
                                    <Button
                                        asChild
                                        variant="outline"
                                        className="h-auto min-h-11 w-full justify-start rounded-2xl border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-700"
                                    >
                                        <Link
                                            href={home()}
                                            onClick={() =>
                                                setMobileNavigationOpen(false)
                                            }
                                        >
                                            <ExternalLink
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                            Buka Website Publik
                                        </Link>
                                    </Button>
                                </div>
                            </SheetContent>
                        </Sheet>

                        <Link
                            href={dashboard()}
                            className="inline-flex size-11 items-center justify-center rounded-full outline-none focus-visible:ring-3 focus-visible:ring-brand/40 lg:hidden"
                            aria-label="Dashboard admin"
                        >
                            <BrandMark decorative className="size-8" />
                        </Link>

                        <div className="hidden min-w-0 sm:block">
                            <p className="text-[10px] font-bold tracking-wider text-slate-600 uppercase">
                                Panel Administrator
                            </p>
                            <p className="truncate text-sm font-semibold text-slate-900">
                                {activeItem?.label ?? 'Admin'}
                            </p>
                        </div>
                    </div>

                    <div className="flex items-center gap-1.5 sm:gap-2">
                        <Button
                            asChild
                            variant="outline"
                            size="sm"
                            className="hidden rounded-full border-slate-200 text-xs font-semibold sm:inline-flex"
                        >
                            <Link href={home()}>Lihat Web</Link>
                        </Button>

                        {user !== null && (
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        className="h-auto min-h-11 gap-2 rounded-full px-1.5 py-1.5 text-left hover:bg-slate-100 sm:px-2"
                                        aria-label="Buka menu akun"
                                        data-test="admin-account-menu-trigger"
                                    >
                                        <Avatar className="size-8">
                                            <AvatarFallback className="bg-brand-soft text-xs font-bold text-brand">
                                                {getInitials(user.name)}
                                            </AvatarFallback>
                                        </Avatar>
                                        <span className="hidden min-w-0 flex-col sm:flex">
                                            <span className="max-w-40 truncate text-xs font-semibold text-slate-900">
                                                {user.name}
                                            </span>
                                            <span className="max-w-40 truncate text-[11px] text-slate-500">
                                                @{user.username}
                                            </span>
                                        </span>
                                        <ChevronsUpDown
                                            className="hidden size-4 text-slate-400 sm:block"
                                            aria-hidden="true"
                                        />
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent
                                    align="end"
                                    className="w-64 rounded-lg"
                                >
                                    <UserMenuContent user={user} />
                                </DropdownMenuContent>
                            </DropdownMenu>
                        )}
                    </div>
                </header>

                <main
                    id="admin-main-content"
                    tabIndex={-1}
                    className="mx-auto w-full max-w-6xl flex-1 px-4 py-6 outline-none sm:px-6 sm:py-8 lg:px-8"
                >
                    <div
                        key={pagePath}
                        className="animate-admin-page-enter motion-reduce:animate-none"
                    >
                        {children}
                    </div>
                </main>
            </div>
        </div>
    );
}
