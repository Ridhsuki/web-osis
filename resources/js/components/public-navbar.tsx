import { Link, usePage } from '@inertiajs/react';
import { Menu, Search, ShieldCheck, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { FocusEvent } from 'react';
import BrandMark from '@/components/brand-mark';
import PublicSearchResults from '@/components/public-search-results';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { publicNavigation } from '@/lib/public-navigation';
import {
    EMPTY_PUBLIC_SEARCH_INDEX,
    filterPublicSearchIndex,
    formatSearchAnnouncement,
} from '@/lib/public-search';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes/admin';

export default function PublicNavbar() {
    const [isMenuOpen, setIsMenuOpen] = useState(false);
    const [searchQuery, setSearchQuery] = useState('');
    const [isDesktopPopoverOpen, setIsDesktopPopoverOpen] = useState(false);
    const [isMobileSearchOpen, setIsMobileSearchOpen] = useState(false);
    const [announcement, setAnnouncement] = useState('');

    const toggleButtonRef = useRef<HTMLButtonElement>(null);
    const firstMobileLinkRef = useRef<HTMLAnchorElement>(null);
    const desktopSearchRef = useRef<HTMLDivElement>(null);
    const desktopInputRef = useRef<HTMLInputElement>(null);
    const mobileSearchTriggerRef = useRef<HTMLButtonElement>(null);
    const mobileInputRef = useRef<HTMLInputElement>(null);

    const { props, url } = usePage();
    const { isCurrentOrParentUrl, isCurrentUrl } = useCurrentUrl();

    const isAuthenticatedAdmin = props.auth?.user != null;
    const searchIndex = props.publicSearch ?? EMPTY_PUBLIC_SEARCH_INDEX;

    const searchResults = useMemo(
        () => filterPublicSearchIndex(searchIndex, searchQuery),
        [searchIndex, searchQuery],
    );

    const trimmedQuery = searchQuery.trim();
    const isDesktopResultsVisible = isDesktopPopoverOpen && trimmedQuery !== '';

    const closeAndResetSearch = (): void => {
        setIsDesktopPopoverOpen(false);
        setIsMobileSearchOpen(false);
        setSearchQuery('');
        setAnnouncement('');
    };

    useEffect(() => {
        setIsMenuOpen(false);
        setIsDesktopPopoverOpen(false);
        setIsMobileSearchOpen(false);
        setSearchQuery('');
        setAnnouncement('');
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

    useEffect(() => {
        if (!isDesktopResultsVisible) {
            return;
        }

        const handlePointerDown = (event: PointerEvent): void => {
            if (
                desktopSearchRef.current &&
                !desktopSearchRef.current.contains(event.target as Node)
            ) {
                setIsDesktopPopoverOpen(false);
            }
        };

        const handleKeyDown = (event: KeyboardEvent): void => {
            if (event.key !== 'Escape') {
                return;
            }

            event.preventDefault();
            setIsDesktopPopoverOpen(false);
            desktopInputRef.current?.focus();
        };

        document.addEventListener('pointerdown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);

        return () => {
            document.removeEventListener('pointerdown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [isDesktopResultsVisible]);

    useEffect(() => {
        const isSearchActive = isDesktopResultsVisible || isMobileSearchOpen;

        if (!isSearchActive || trimmedQuery === '') {
            setAnnouncement('');

            return;
        }

        const timer = window.setTimeout(() => {
            setAnnouncement(
                formatSearchAnnouncement(trimmedQuery, searchResults),
            );
        }, 180);

        return () => window.clearTimeout(timer);
    }, [
        trimmedQuery,
        searchResults,
        isDesktopResultsVisible,
        isMobileSearchOpen,
    ]);

    const handleDesktopContainerBlur = (
        event: FocusEvent<HTMLDivElement>,
    ): void => {
        const nextFocusTarget = event.relatedTarget;

        if (
            nextFocusTarget instanceof Node &&
            !desktopSearchRef.current?.contains(nextFocusTarget)
        ) {
            setIsDesktopPopoverOpen(false);
        }
    };

    const isActive = (href: string): boolean =>
        href === '/' ? isCurrentUrl(href) : isCurrentOrParentUrl(href);

    return (
        <header className="sticky top-0 z-40 w-full border-b border-slate-100 bg-white/95 backdrop-blur-md">
            <div className="mx-auto flex h-16 max-w-7xl items-center justify-between gap-2.5 px-4 sm:h-18 sm:gap-4 sm:px-6 lg:px-8">
                <Link
                    href="/"
                    className="flex min-h-11 min-w-0 shrink items-center gap-2.5 rounded-full outline-none select-none focus-visible:ring-3 focus-visible:ring-brand/30 sm:gap-3"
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

                {/* Desktop & Tablet Inline Search */}
                <div
                    ref={desktopSearchRef}
                    onBlur={handleDesktopContainerBlur}
                    className="relative hidden max-w-xs flex-1 md:block lg:max-w-sm"
                >
                    <div className="relative flex items-center">
                        <Search
                            aria-hidden="true"
                            className="pointer-events-none absolute left-3.5 size-4 text-slate-500"
                        />
                        <input
                            ref={desktopInputRef}
                            type="text"
                            value={searchQuery}
                            onFocus={() => setIsDesktopPopoverOpen(true)}
                            onChange={(event) => {
                                setSearchQuery(event.target.value);
                                setIsDesktopPopoverOpen(true);
                            }}
                            placeholder="Cari anggota, divisi, atau berita..."
                            aria-label="Cari anggota, divisi, atau berita"
                            aria-expanded={isDesktopResultsVisible}
                            aria-controls="public-desktop-search-results"
                            autoComplete="off"
                            className="h-11 w-full rounded-full border border-transparent bg-[#F1F5F9] py-2 pr-11 pl-10 text-xs text-slate-800 transition-all placeholder:text-slate-600 focus:border-brand/40 focus:bg-white focus:ring-2 focus:ring-brand/20 focus:outline-none"
                        />
                        {searchQuery !== '' && (
                            <button
                                type="button"
                                aria-label="Hapus pencarian"
                                onClick={() => {
                                    setSearchQuery('');
                                    setAnnouncement('');
                                    desktopInputRef.current?.focus();
                                }}
                                className="absolute right-1 inline-flex size-11 items-center justify-center rounded-full text-slate-500 transition-colors outline-none hover:text-slate-700 focus-visible:ring-2 focus-visible:ring-brand/30"
                            >
                                <X aria-hidden="true" className="size-3.5" />
                            </button>
                        )}
                    </div>

                    {isDesktopResultsVisible && (
                        <div
                            id="public-desktop-search-results"
                            role="region"
                            aria-label="Hasil pencarian"
                            className="absolute right-0 left-0 z-50 mt-2 rounded-2xl border border-slate-100 bg-white p-3 text-xs shadow-xl"
                        >
                            <PublicSearchResults
                                query={searchQuery}
                                results={searchResults}
                                onSelectResult={closeAndResetSearch}
                            />
                        </div>
                    )}
                </div>

                <div className="hidden items-center gap-1 lg:flex">
                    <nav
                        aria-label="Navigasi utama"
                        className={cn(
                            'flex items-center gap-1',
                            isAuthenticatedAdmin && 'mr-3',
                        )}
                    >
                        {publicNavigation.map((item) => {
                            const active = isActive(item.href);

                            return (
                                <Link
                                    key={item.href}
                                    href={item.href}
                                    aria-current={active ? 'page' : undefined}
                                    className={cn(
                                        'inline-flex min-h-11 items-center rounded-full px-4 py-2 text-xs font-medium transition-colors outline-none focus-visible:ring-3 focus-visible:ring-brand/30',
                                        active
                                            ? 'bg-brand-soft font-semibold text-brand-hover'
                                            : 'text-slate-600 hover:bg-slate-50 hover:text-ink',
                                    )}
                                >
                                    {item.label}
                                </Link>
                            );
                        })}
                    </nav>

                    {isAuthenticatedAdmin && (
                        <Link
                            href={dashboard()}
                            data-test="public-admin-dashboard-link"
                            className="inline-flex min-h-11 items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-xs font-semibold text-white shadow-sm shadow-blue-600/20 transition-all outline-none hover:bg-brand-hover focus-visible:ring-3 focus-visible:ring-brand/40"
                        >
                            <ShieldCheck
                                aria-hidden="true"
                                className="size-3.5"
                            />
                            <span>Admin Dashboard</span>
                        </Link>
                    )}
                </div>

                <div className="flex shrink-0 items-center gap-1 lg:hidden">
                    {isAuthenticatedAdmin && (
                        <Link
                            href={dashboard()}
                            data-test="public-tablet-admin-dashboard-link"
                            className="hidden min-h-11 items-center gap-1.5 rounded-full bg-brand px-3.5 py-2 text-xs font-semibold text-white shadow-2xs transition-colors outline-none hover:bg-brand-hover focus-visible:ring-3 focus-visible:ring-brand/40 sm:inline-flex"
                        >
                            <ShieldCheck
                                aria-hidden="true"
                                className="size-3.5"
                            />
                            <span>Admin Dashboard</span>
                        </Link>
                    )}
                    <button
                        ref={mobileSearchTriggerRef}
                        type="button"
                        aria-haspopup="dialog"
                        aria-expanded={isMobileSearchOpen}
                        aria-controls="public-mobile-search-dialog"
                        aria-label="Buka pencarian"
                        onClick={() => {
                            setIsMenuOpen(false);
                            setIsMobileSearchOpen(true);
                        }}
                        className="inline-flex size-11 items-center justify-center rounded-full text-slate-700 transition-colors outline-none hover:bg-slate-100 focus-visible:ring-3 focus-visible:ring-brand/30 md:hidden"
                    >
                        <Search aria-hidden="true" className="size-5" />
                    </button>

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
                        onClick={() => {
                            setIsDesktopPopoverOpen(false);
                            setIsMenuOpen((open) => !open);
                        }}
                        className="inline-flex size-11 items-center justify-center rounded-full text-slate-700 transition-colors outline-none hover:bg-slate-100 focus-visible:ring-3 focus-visible:ring-brand/30 lg:hidden"
                    >
                        {isMenuOpen ? (
                            <X aria-hidden="true" className="size-5" />
                        ) : (
                            <Menu aria-hidden="true" className="size-5" />
                        )}
                    </button>
                </div>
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
                                                'flex min-h-11 items-center rounded-2xl px-4 py-2.5 text-left text-xs font-medium transition-colors outline-none focus-visible:ring-3 focus-visible:ring-brand/30 sm:text-sm',
                                                active
                                                    ? 'bg-brand-soft font-semibold text-brand-hover'
                                                    : 'bg-slate-50 text-slate-700 hover:bg-slate-100',
                                            )}
                                        >
                                            {item.label}
                                        </Link>
                                    </li>
                                );
                            })}
                            {isAuthenticatedAdmin && (
                                <li className="col-span-2">
                                    <Link
                                        href={dashboard()}
                                        data-test="public-mobile-admin-dashboard-link"
                                        onClick={() => setIsMenuOpen(false)}
                                        className="flex min-h-11 items-center justify-center gap-2 rounded-2xl bg-brand px-4 py-2.5 text-xs font-semibold text-white shadow-sm shadow-blue-600/20 transition-colors outline-none hover:bg-brand-hover focus-visible:ring-3 focus-visible:ring-brand/40 sm:text-sm"
                                    >
                                        <ShieldCheck
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                        <span>Admin Dashboard</span>
                                    </Link>
                                </li>
                            )}
                        </ul>
                    </nav>
                </div>
            )}

            <Dialog
                open={isMobileSearchOpen}
                onOpenChange={(open) => {
                    setIsMobileSearchOpen(open);
                    if (!open) {
                        setAnnouncement('');
                    }
                }}
            >
                <DialogContent
                    id="public-mobile-search-dialog"
                    showCloseButton={false}
                    onOpenAutoFocus={(event) => {
                        event.preventDefault();
                        mobileInputRef.current?.focus();
                    }}
                    onCloseAutoFocus={(event) => {
                        if (!mobileSearchTriggerRef.current) {
                            return;
                        }

                        event.preventDefault();
                        mobileSearchTriggerRef.current.focus();
                    }}
                    className="top-0 left-0 flex max-h-[calc(100svh-1rem)] w-full max-w-full translate-x-0 translate-y-0 flex-col gap-3 rounded-t-none rounded-b-3xl border-x-0 border-t-0 border-b border-slate-100 bg-white p-4 shadow-xl sm:max-w-full"
                >
                    <DialogDescription className="sr-only">
                        Cari divisi, anggota, atau berita OSIS SMP Baitul Quran
                        Yogyakarta.
                    </DialogDescription>

                    <div className="flex items-center justify-between gap-3">
                        <DialogTitle className="font-display text-sm font-bold text-ink">
                            Pencarian
                        </DialogTitle>
                        <button
                            type="button"
                            aria-label="Tutup pencarian"
                            onClick={() => setIsMobileSearchOpen(false)}
                            className="inline-flex size-11 items-center justify-center rounded-full text-slate-500 transition-colors outline-none hover:bg-slate-100 hover:text-slate-800 focus-visible:ring-3 focus-visible:ring-brand/30"
                        >
                            <X aria-hidden="true" className="size-4" />
                        </button>
                    </div>

                    <div className="relative flex items-center">
                        <Search
                            aria-hidden="true"
                            className="pointer-events-none absolute left-3.5 size-4 text-slate-500"
                        />
                        <input
                            ref={mobileInputRef}
                            type="text"
                            value={searchQuery}
                            onChange={(event) =>
                                setSearchQuery(event.target.value)
                            }
                            placeholder="Cari anggota, divisi, atau berita..."
                            aria-label="Cari anggota, divisi, atau berita"
                            autoComplete="off"
                            className="h-11 w-full rounded-full border border-transparent bg-[#F1F5F9] py-2.5 pr-11 pl-10 text-sm text-slate-800 transition-all placeholder:text-slate-600 focus:border-brand/40 focus:bg-white focus:ring-2 focus:ring-brand/20 focus:outline-none"
                        />
                        {searchQuery !== '' && (
                            <button
                                type="button"
                                aria-label="Hapus pencarian"
                                onClick={() => {
                                    setSearchQuery('');
                                    setAnnouncement('');
                                    mobileInputRef.current?.focus();
                                }}
                                className="absolute right-1 inline-flex size-11 items-center justify-center rounded-full text-slate-500 transition-colors outline-none hover:text-slate-700 focus-visible:ring-2 focus-visible:ring-brand/30"
                            >
                                <X aria-hidden="true" className="size-4" />
                            </button>
                        )}
                    </div>

                    {trimmedQuery !== '' ? (
                        <div className="min-h-0 flex-1 overflow-y-auto rounded-2xl border border-slate-200/70 bg-[#F8FAFC] p-3 text-xs">
                            <PublicSearchResults
                                query={searchQuery}
                                results={searchResults}
                                onSelectResult={closeAndResetSearch}
                                variant="mobile"
                            />
                        </div>
                    ) : (
                        <p className="py-2 text-center text-xs text-slate-500">
                            Ketik nama divisi, anggota, atau judul berita.
                        </p>
                    )}
                </DialogContent>
            </Dialog>

            <div
                role="status"
                aria-live="polite"
                aria-atomic="true"
                className="sr-only"
            >
                {announcement}
            </div>
        </header>
    );
}
