import { Link, usePage } from '@inertiajs/react';
import BrandMark from '@/components/brand-mark';
import { publicFooterNavigation } from '@/lib/public-navigation';

export default function PublicFooter() {
    const { name } = usePage().props;
    const year = new Date().getFullYear();

    return (
        <footer className="bg-footer text-slate-300">
            <div className="mx-auto max-w-7xl px-4 pt-12 pb-8 sm:px-6 sm:pt-14 sm:pb-10 lg:px-8">
                <div className="grid gap-8 border-b border-white/10 pb-10 sm:grid-cols-2 sm:gap-10 sm:pb-12 lg:grid-cols-4">
                    <div className="space-y-3 sm:col-span-2">
                        <div className="flex items-center gap-3">
                            <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-white">
                                <BrandMark decorative className="size-10" />
                            </span>
                            <div className="leading-tight">
                                <p className="font-display text-sm font-extrabold tracking-tight text-white">
                                    OSIS SMP BQ
                                    <span className="text-brand">.</span>
                                </p>
                                <p className="text-[10px] font-medium tracking-wider text-slate-400 uppercase">
                                    Baitul Quran Yogyakarta
                                </p>
                            </div>
                        </div>
                        <p className="max-w-sm text-xs leading-relaxed text-slate-400">
                            Sistem Profil Organisasi &amp; Manajemen Konten{' '}
                            {name}.
                        </p>
                    </div>

                    <nav
                        aria-label="Navigasi footer"
                        className="grid gap-8 sm:col-span-2 sm:grid-cols-2 sm:gap-10 lg:col-span-2"
                    >
                        {publicFooterNavigation.map((group) => (
                            <div
                                key={group.title}
                                className="space-y-2.5 sm:space-y-3"
                            >
                                <p className="font-display text-xs font-bold tracking-wider text-white uppercase">
                                    {group.title}
                                </p>
                                <ul className="space-y-0 text-xs text-slate-400">
                                    {group.items.map((item) => (
                                        <li key={item.href}>
                                            <Link
                                                href={item.href}
                                                className="inline-flex min-h-11 items-center rounded-sm transition-colors outline-none hover:text-white focus-visible:ring-3 focus-visible:ring-brand/40"
                                            >
                                                {item.label}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ))}
                    </nav>
                </div>

                <div className="flex flex-col items-center justify-between gap-3 pt-8 text-[11px] text-slate-400 sm:flex-row">
                    <p>
                        &copy; {year} {name}. Hak Cipta Dilindungi.
                    </p>
                    <p>Yogyakarta, Indonesia</p>
                </div>
            </div>
        </footer>
    );
}
