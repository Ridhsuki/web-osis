import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import BrandMark from '@/components/brand-mark';

type ErrorLayoutProps = {
    children: ReactNode;
};

/**
 * Minimal shell for error pages. It intentionally avoids the shared public
 * navbar, footer, and search index because an error response may arrive with
 * incomplete or failed shared props.
 */
export default function ErrorLayout({ children }: ErrorLayoutProps) {
    const year = new Date().getFullYear();

    return (
        <div className="flex min-h-svh flex-col bg-white">
            <a
                href="#main-content"
                className="sr-only rounded-full bg-brand px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:outline-none focus-visible:ring-3 focus-visible:ring-brand/40"
            >
                Lompat ke konten utama
            </a>

            <header className="border-b border-slate-100 bg-white">
                <div className="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-4 px-4 sm:h-18 sm:px-6 lg:px-8">
                    <Link
                        href="/"
                        className="flex min-h-11 min-w-0 items-center gap-2.5 rounded-full outline-none select-none focus-visible:ring-3 focus-visible:ring-brand/30 sm:gap-3"
                    >
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-white shadow-xs">
                            <BrandMark decorative className="size-full" />
                        </span>
                        <span className="min-w-0 leading-tight">
                            <span className="block truncate font-display text-sm font-extrabold tracking-tight text-ink sm:text-base">
                                OSIS SMP BQ
                                <span className="text-brand">.</span>
                            </span>
                            <span className="block truncate text-[9px] font-medium tracking-wider text-ink-muted uppercase sm:text-[10px]">
                                Baitul Quran Yogyakarta
                            </span>
                        </span>
                    </Link>

                    <nav aria-label="Navigasi pemulihan">
                        <Link
                            href="/"
                            className="inline-flex min-h-11 items-center rounded-full border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40 motion-reduce:transition-none"
                        >
                            Beranda
                        </Link>
                    </nav>
                </div>
            </header>

            <main id="main-content" className="flex-1">
                {children}
            </main>

            <footer className="border-t border-slate-100 py-6">
                <p className="px-4 text-center text-[11px] text-slate-500">
                    &copy; {year} OSIS SMP Baitul Quran Yogyakarta. Hak Cipta
                    Dilindungi.
                </p>
            </footer>
        </div>
    );
}
