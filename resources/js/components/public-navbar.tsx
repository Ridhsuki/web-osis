import { Link, usePage } from '@inertiajs/react';
import { Menu, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import BrandMark from '@/components/brand-mark';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { publicNavigation } from '@/lib/public-navigation';
import { cn } from '@/lib/utils';

export default function PublicNavbar() {
    const [isMenuOpen, setIsMenuOpen] = useState(false);
    const toggleButtonRef = useRef<HTMLButtonElement>(null);
    const firstMobileLinkRef = useRef<HTMLAnchorElement>(null);
    const { url } = usePage();
    const { isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();

    useEffect(() => {
        setIsMenuOpen(false);
    }, [url]);

    useEffect(() => {
        if (!isMenuOpen) {
            return;
        }

        firstMobileLinkRef.current?.focus();

        const handleKeyDown = (event: KeyboardEvent): void => {
            if (event.key !== 'Escape') {
                return;
            }

            setIsMenuOpen(false);
            toggleButtonRef.current?.focus();
        };

        document.addEventListener('keydown', handleKeyDown);

        return () => document.removeEventListener('keydown', handleKeyDown);
    }, [isMenuOpen]);

    const isActive = (href: string): boolean =>
        href === '/' ? isCurrentUrl(href) : isCurrentOrParentUrl(href);

    return (
        <header className="sticky top-0 z-40 w-full border-b border-slate-100 bg-white/95 backdrop-blur-md">
            <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-3 px-4 sm:h-18 sm:px-6 lg:px-8">
                <Link
                    href="/"
                    className="flex min-w-0 shrink items-center gap-2.5 rounded-full outline-none select-none focus-visible:ring-3 focus-visible:ring-brand/30 sm:gap-3"
                >
                    <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-white shadow-xs sm:size-11">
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

                <nav
                    aria-label="Navigasi utama"
                    className="hidden items-center gap-1 lg:flex"
                >
                    {publicNavigation.map((item) => {
                        const active = isActive(item.href);

                        return (
                            <Link
                                key={item.href}
                                href={item.href}
                                aria-current={active ? 'page' : undefined}
                                className={cn(
                                    'rounded-full px-4 py-2 text-xs font-medium transition-colors outline-none focus-visible:ring-3 focus-visible:ring-brand/30',
                                    active
                                        ? 'bg-brand-soft font-semibold text-brand'
                                        : 'text-slate-600 hover:bg-slate-50 hover:text-ink',
                                )}
                            >
                                {item.label}
                            </Link>
                        );
                    })}
                </nav>

                <button
                    ref={toggleButtonRef}
                    type="button"
                    aria-expanded={isMenuOpen}
                    aria-controls="public-mobile-navigation"
                    aria-label={
                        isMenuOpen
                            ? 'Tutup menu navigasi'
                            : 'Buka menu navigasi'
                    }
                    onClick={() => setIsMenuOpen((open) => !open)}
                    className="rounded-full p-2 text-slate-700 transition-colors outline-none hover:bg-slate-100 focus-visible:ring-3 focus-visible:ring-brand/30 lg:hidden"
                >
                    {isMenuOpen ? (
                        <X aria-hidden="true" className="size-5" />
                    ) : (
                        <Menu aria-hidden="true" className="size-5" />
                    )}
                </button>
            </div>

            {isMenuOpen && (
                <div
                    id="public-mobile-navigation"
                    className="border-t border-slate-100 bg-white px-4 pt-3.5 pb-5 shadow-xl lg:hidden"
                >
                    <nav aria-label="Navigasi seluler">
                        <ul className="grid grid-cols-2 gap-2">
                            {publicNavigation.map((item, index) => {
                                const active = isActive(item.href);

                                return (
                                    <li key={item.href}>
                                        <Link
                                            ref={
                                                index === 0
                                                    ? firstMobileLinkRef
                                                    : undefined
                                            }
                                            href={item.href}
                                            aria-current={
                                                active ? 'page' : undefined
                                            }
                                            onClick={() => setIsMenuOpen(false)}
                                            className={cn(
                                                'block rounded-2xl px-4 py-2.5 text-left text-xs font-medium transition-colors outline-none focus-visible:ring-3 focus-visible:ring-brand/30 sm:text-sm',
                                                active
                                                    ? 'bg-brand-soft font-semibold text-brand'
                                                    : 'bg-slate-50 text-slate-700 hover:bg-slate-100',
                                            )}
                                        >
                                            {item.label}
                                        </Link>
                                    </li>
                                );
                            })}
                        </ul>
                    </nav>
                </div>
            )}
        </header>
    );
}
