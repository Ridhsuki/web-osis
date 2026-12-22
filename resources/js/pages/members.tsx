import { Link, router } from '@inertiajs/react';
import { Filter, Loader2, Search, Users } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import FadeUp from '@/components/fade-up';
import MemberCard from '@/components/member-card';
import MemberDetailModal from '@/components/member-detail-modal';
import SeoHead from '@/components/seo-head';
import { cn } from '@/lib/utils';
import type { PublicMember } from '@/types';

type DivisionOption = {
    id: number;
    name: string;
};

type MemberFilters = {
    division_id: number | null;
    gender: PublicMember['gender'] | null;
    q: string | null;
};

type PaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

type MemberPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

type MembersProps = {
    members: PublicMember[];
    divisions: DivisionOption[];
    filters: MemberFilters;
    pagination: MemberPagination;
    total_members: number;
};

const SEARCH_MAX_LENGTH = 100;
const SEARCH_DEBOUNCE_MS = 350;

const genderOptions: { id: MemberFilters['gender']; label: string }[] = [
    { id: null, label: 'Semua' },
    { id: 'male', label: 'Ikhwan' },
    { id: 'female', label: 'Akhwat' },
];

function buildQuery(filters: MemberFilters): Record<string, string> {
    const query: Record<string, string> = {};

    if (filters.division_id !== null) {
        query.division_id = String(filters.division_id);
    }

    if (filters.gender !== null) {
        query.gender = filters.gender;
    }

    if (filters.q !== null && filters.q !== '') {
        query.q = filters.q;
    }

    return query;
}

function FilterPill({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={cn(
                'inline-flex min-h-11 shrink-0 items-center rounded-full px-3.5 py-2 text-xs font-semibold transition outline-none focus-visible:ring-3 focus-visible:ring-brand/40 sm:px-4',
                active
                    ? 'bg-brand text-white shadow-2xs'
                    : 'bg-white text-slate-600 hover:text-slate-900',
            )}
        >
            {children}
        </button>
    );
}

function DirectoryPagination({ pagination }: { pagination: MemberPagination }) {
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label="Navigasi halaman direktori anggota"
            className="mt-8 flex flex-wrap items-center justify-center gap-1.5 sm:mt-10 sm:gap-2"
        >
            {pagination.links.map((link, index) => {
                if (link.url === null) {
                    const isEllipsis = link.label.trim() === '...';

                    return (
                        <span
                            key={`${link.label}-${index}`}
                            aria-hidden={isEllipsis ? true : undefined}
                            aria-disabled={!isEllipsis ? true : undefined}
                            className="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-500 select-none sm:px-4"
                        >
                            {link.label}
                        </span>
                    );
                }

                if (link.active) {
                    return (
                        <span
                            key={`${link.label}-${index}`}
                            aria-current="page"
                            className="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full bg-brand px-3 py-2 text-xs font-semibold text-white shadow-2xs sm:px-4"
                        >
                            {link.label}
                        </span>
                    );
                }

                return (
                    <Link
                        key={`${link.label}-${index}`}
                        href={link.url}
                        preserveScroll
                        className="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40 sm:px-4"
                    >
                        {link.label}
                    </Link>
                );
            })}
        </nav>
    );
}

export default function Members({
    members,
    divisions,
    filters,
    pagination,
    total_members,
}: MembersProps) {
    const [selectedMember, setSelectedMember] = useState<PublicMember | null>(
        null,
    );
    const [searchTerm, setSearchTerm] = useState(filters.q ?? '');
    const [isProcessing, setIsProcessing] = useState(false);
    const [statusAnnouncement, setStatusAnnouncement] = useState('');
    const openerRef = useRef<HTMLButtonElement | null>(null);
    const submittedQueryRef = useRef<string | null>(filters.q ?? null);
    const pendingVisitsRef = useRef(0);
    const pendingQueryRef = useRef<string | null>(null);

    const { division_id, gender, q } = filters;
    const hasActiveFilters =
        division_id !== null || gender !== null || q !== null;

    const beginProcessing = useCallback((serializedQuery: string): void => {
        pendingQueryRef.current = serializedQuery;
        pendingVisitsRef.current += 1;
        setIsProcessing(true);
        setStatusAnnouncement('Memperbarui daftar anggota.');
    }, []);

    const finishProcessing = useCallback((serializedQuery: string): void => {
        pendingVisitsRef.current = Math.max(0, pendingVisitsRef.current - 1);

        if (pendingQueryRef.current === serializedQuery) {
            pendingQueryRef.current = null;
        }

        if (pendingVisitsRef.current === 0) {
            setIsProcessing(false);
        }
    }, []);

    const announceProcessingFailure = useCallback((): void => {
        setStatusAnnouncement(
            'Gagal memperbarui daftar anggota. Silakan coba lagi.',
        );
    }, []);

    const applyFilters = useCallback(
        (overrides: Partial<MemberFilters>, preserveScroll = true): void => {
            const next: MemberFilters = {
                division_id: division_id,
                gender: gender,
                q: q,
                ...overrides,
            };
            const query = buildQuery(next);
            const serializedQuery = JSON.stringify(query);

            if (
                serializedQuery ===
                JSON.stringify(
                    buildQuery({
                        division_id,
                        gender,
                        q,
                    }),
                )
            ) {
                return;
            }

            if (serializedQuery === pendingQueryRef.current) {
                return;
            }

            submittedQueryRef.current = next.q;
            beginProcessing(serializedQuery);

            router.get('/anggota', query, {
                preserveState: true,
                preserveScroll,
                onFinish: () => finishProcessing(serializedQuery),
                onHttpException: announceProcessingFailure,
                onNetworkError: announceProcessingFailure,
            });
        },
        [
            division_id,
            gender,
            q,
            beginProcessing,
            finishProcessing,
            announceProcessingFailure,
        ],
    );

    useEffect(() => {
        const normalizedQuery = filters.q ?? null;

        if (normalizedQuery === submittedQueryRef.current) {
            return;
        }

        submittedQueryRef.current = normalizedQuery;
        setSearchTerm(normalizedQuery ?? '');
    }, [filters.q]);

    useEffect(() => {
        const normalized = searchTerm.trim().slice(0, SEARCH_MAX_LENGTH);

        if (normalized === (q ?? '')) {
            return;
        }

        const timeout = window.setTimeout(() => {
            applyFilters({ q: normalized === '' ? null : normalized });
        }, SEARCH_DEBOUNCE_MS);

        return () => window.clearTimeout(timeout);
    }, [searchTerm, q, applyFilters]);

    const handleSearchSubmit = (event: FormEvent<HTMLFormElement>): void => {
        event.preventDefault();
        const normalized = searchTerm.trim().slice(0, SEARCH_MAX_LENGTH);

        applyFilters({ q: normalized === '' ? null : normalized });
    };

    const resetFilters = (): void => {
        if (!hasActiveFilters) {
            return;
        }

        submittedQueryRef.current = null;
        setSearchTerm('');
        beginProcessing('{}');

        const resetOptions = {
            preserveState: true,
            onFinish: () => finishProcessing('{}'),
            onHttpException: announceProcessingFailure,
            onNetworkError: announceProcessingFailure,
        };

        router.get('/anggota', {}, resetOptions);
    };

    const handleSelectMember = (
        member: PublicMember,
        trigger: HTMLButtonElement,
    ): void => {
        openerRef.current = trigger;
        setSelectedMember(member);
    };

    return (
        <>
            <SeoHead title="Anggota" />

            <p role="status" aria-live="polite" className="sr-only">
                {statusAnnouncement}
            </p>

            <div className="bg-white py-8 sm:py-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <FadeUp immediate>
                        <div className="mb-7 flex flex-col justify-between gap-4 sm:mb-10 sm:gap-6 md:flex-row md:items-end">
                            <div>
                                <div className="mb-3 inline-flex items-center gap-2 rounded-full bg-brand-soft px-3.5 py-1 text-xs font-semibold text-brand-hover">
                                    <Users
                                        aria-hidden="true"
                                        className="size-3.5"
                                    />
                                    <span>Direktori Pengurus</span>
                                </div>
                                <h1 className="mb-2 font-display text-2xl font-extrabold tracking-tight text-ink sm:text-4xl">
                                    Profil Anggota Organisasi
                                </h1>
                                <p className="max-w-xl text-xs text-ink-muted sm:text-sm">
                                    Saring profil anggota berdasarkan divisi
                                    maupun kategori Ikhwan dan Akhwat, serta
                                    klik kartu untuk melihat visi dan misi
                                    lengkap.
                                </p>
                            </div>

                            <form
                                role="search"
                                onSubmit={handleSearchSubmit}
                                className="relative w-full md:w-72"
                            >
                                <label
                                    htmlFor="member-search"
                                    className="sr-only"
                                >
                                    Cari anggota berdasarkan nama atau visi misi
                                </label>
                                <Search
                                    aria-hidden="true"
                                    className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-500"
                                />
                                <input
                                    id="member-search"
                                    type="search"
                                    value={searchTerm}
                                    onChange={(event) =>
                                        setSearchTerm(event.target.value)
                                    }
                                    placeholder="Cari nama atau visi misi..."
                                    autoComplete="off"
                                    className="h-11 w-full rounded-full border border-slate-200 bg-[#F8FAFC] py-2 pr-4 pl-10 text-xs text-ink transition outline-none placeholder:text-slate-600 focus:border-brand focus:bg-white focus-visible:ring-3 focus-visible:ring-brand/20 sm:text-sm"
                                />
                            </form>
                        </div>
                    </FadeUp>

                    <FadeUp immediate delay={80}>
                        <div className="mb-7 flex flex-col justify-between gap-3.5 rounded-2xl bg-surface p-3.5 sm:mb-10 sm:gap-4 sm:rounded-3xl sm:p-5 lg:flex-row lg:items-center">
                            <div className="no-scrollbar flex items-center gap-2 overflow-x-auto pb-1 sm:flex-wrap sm:overflow-visible sm:pb-0">
                                <span className="mr-1 inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold text-slate-600">
                                    <Filter
                                        aria-hidden="true"
                                        className="size-3.5"
                                    />
                                    Divisi:
                                </span>
                                <FilterPill
                                    active={division_id === null}
                                    onClick={() =>
                                        applyFilters(
                                            { division_id: null },
                                            false,
                                        )
                                    }
                                >
                                    Semua ({total_members})
                                </FilterPill>
                                {divisions.map((division) => (
                                    <FilterPill
                                        key={division.id}
                                        active={division_id === division.id}
                                        onClick={() =>
                                            applyFilters(
                                                { division_id: division.id },
                                                false,
                                            )
                                        }
                                    >
                                        {division.name}
                                    </FilterPill>
                                ))}
                            </div>

                            <div className="grid w-full grid-cols-3 items-center gap-1 rounded-full border border-slate-200/70 bg-white p-1 sm:flex sm:w-auto">
                                {genderOptions.map((option) => (
                                    <button
                                        key={option.label}
                                        type="button"
                                        onClick={() =>
                                            applyFilters(
                                                { gender: option.id },
                                                false,
                                            )
                                        }
                                        aria-pressed={gender === option.id}
                                        className={cn(
                                            'inline-flex min-h-11 items-center justify-center rounded-full px-3 py-2 text-center text-xs font-semibold transition outline-none focus-visible:ring-3 focus-visible:ring-brand/40 sm:px-4',
                                            gender === option.id
                                                ? 'bg-ink text-white'
                                                : 'text-slate-600 hover:text-slate-900',
                                        )}
                                    >
                                        {option.label}
                                    </button>
                                ))}
                            </div>
                        </div>
                    </FadeUp>

                    {total_members > 0 ? (
                        <div aria-busy={isProcessing}>
                            <div className="mb-5 flex flex-wrap items-center justify-between gap-3 sm:mb-6">
                                <p
                                    aria-live="polite"
                                    className="text-xs text-ink-muted sm:text-sm"
                                >
                                    Menampilkan{' '}
                                    <span className="font-semibold text-ink">
                                        {pagination.from ?? 0}&ndash;
                                        {pagination.to ?? 0}
                                    </span>{' '}
                                    dari{' '}
                                    <span className="font-semibold text-ink">
                                        {pagination.total}
                                    </span>{' '}
                                    anggota
                                </p>

                                {isProcessing && (
                                    <span
                                        aria-hidden="true"
                                        className="inline-flex items-center gap-1.5 text-[11px] font-semibold text-brand sm:text-xs"
                                    >
                                        <Loader2 className="size-3.5 animate-spin motion-reduce:animate-none" />
                                        Memperbarui hasil...
                                    </span>
                                )}

                                {hasActiveFilters && (
                                    <button
                                        type="button"
                                        onClick={resetFilters}
                                        className="inline-flex min-h-11 items-center rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40"
                                    >
                                        Reset Filter
                                    </button>
                                )}
                            </div>

                            {members.length === 0 ? (
                                <div className="rounded-3xl border border-dashed border-slate-200 p-10 text-center sm:p-14">
                                    <Users
                                        aria-hidden="true"
                                        className="mx-auto mb-3 size-6 text-slate-300"
                                    />
                                    <p className="mb-1 font-display text-base font-bold text-ink">
                                        Tidak ada anggota yang sesuai filter
                                    </p>
                                    <p className="mb-4 text-xs text-ink-muted sm:text-sm">
                                        Coba ubah pilihan divisi, jenis kelamin,
                                        atau kata kunci pencarian.
                                    </p>
                                    <button
                                        type="button"
                                        onClick={resetFilters}
                                        className="inline-flex min-h-11 items-center rounded-full bg-brand px-5 py-2 text-xs font-semibold text-white transition outline-none hover:bg-brand-hover focus-visible:ring-3 focus-visible:ring-brand/40"
                                    >
                                        Reset Filter
                                    </button>
                                </div>
                            ) : (
                                <>
                                    <div
                                        className={cn(
                                            'grid grid-cols-1 gap-4 transition-opacity motion-reduce:transition-none sm:grid-cols-2 sm:gap-6 lg:grid-cols-4',
                                            isProcessing && 'opacity-60',
                                        )}
                                    >
                                        {members.map((member, index) => (
                                            <FadeUp
                                                key={member.id}
                                                immediate={index < 4}
                                                delay={(index % 4) * 60}
                                            >
                                                <MemberCard
                                                    member={member}
                                                    variant="grid"
                                                    headingLevel="h2"
                                                    priority={index === 0}
                                                    onSelect={
                                                        handleSelectMember
                                                    }
                                                />
                                            </FadeUp>
                                        ))}
                                    </div>

                                    <DirectoryPagination
                                        pagination={pagination}
                                    />
                                </>
                            )}
                        </div>
                    ) : (
                        <div className="rounded-3xl border border-dashed border-slate-200 p-10 text-center sm:p-14">
                            <Users
                                aria-hidden="true"
                                className="mx-auto mb-3 size-6 text-slate-300"
                            />
                            <p className="mb-1 font-display text-base font-bold text-ink">
                                Belum ada anggota yang terdaftar
                            </p>
                            <p className="text-xs text-ink-muted sm:text-sm">
                                Direktori pengurus akan tampil di sini setelah
                                data anggota ditambahkan.
                            </p>
                        </div>
                    )}
                </div>
            </div>

            <MemberDetailModal
                member={selectedMember}
                onClose={() => setSelectedMember(null)}
                returnFocusTo={openerRef.current}
            />
        </>
    );
}
