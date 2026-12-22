import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Layers, Users } from 'lucide-react';
import { useRef, useState } from 'react';
import FadeUp from '@/components/fade-up';
import MemberCard from '@/components/member-card';
import MemberDetailModal from '@/components/member-detail-modal';
import PageHeading from '@/components/page-heading';
import SeoHead from '@/components/seo-head';
import { index as membersIndex } from '@/routes/members';
import type { PublicMember } from '@/types';

type DivisionPayload = {
    id: number;
    name: string;
    sort_order: number;
    members: PublicMember[];
};

type DivisionPaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

type DivisionPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: DivisionPaginationLink[];
};

type DivisionsProps = {
    divisions: DivisionPayload[];
    pagination: DivisionPagination;
};

function DivisionPaginationControls({
    pagination,
}: {
    pagination: DivisionPagination;
}) {
    if (pagination.last_page <= 1) {
        return null;
    }

    const lastLinkIndex = pagination.links.length - 1;

    return (
        <div className="mt-8 flex flex-col items-center justify-between gap-4 border-t border-slate-200 pt-6 text-center sm:mt-10 sm:flex-row sm:text-left">
            <p className="text-xs text-slate-600">
                Menampilkan halaman{' '}
                <span className="font-semibold text-ink">
                    {pagination.current_page}
                </span>{' '}
                dari{' '}
                <span className="font-semibold text-ink">
                    {pagination.last_page}
                </span>{' '}
                (Total {pagination.total} divisi)
            </p>

            <nav
                aria-label="Navigasi halaman divisi"
                className="flex flex-wrap items-center justify-center gap-2"
            >
                {pagination.links.map((link, index) => {
                    const isPrevious = index === 0;
                    const isNext = index === lastLinkIndex;

                    const content = isPrevious ? (
                        <>
                            <ChevronLeft
                                aria-hidden="true"
                                className="size-3.5"
                            />
                            <span>{link.label}</span>
                        </>
                    ) : isNext ? (
                        <>
                            <span>{link.label}</span>
                            <ChevronRight
                                aria-hidden="true"
                                className="size-3.5"
                            />
                        </>
                    ) : (
                        <span>{link.label}</span>
                    );

                    if (link.url === null) {
                        return (
                            <span
                                key={`${link.label}-${index}`}
                                aria-disabled="true"
                                className="inline-flex min-h-11 min-w-11 items-center justify-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-600 select-none sm:px-4"
                            >
                                {content}
                            </span>
                        );
                    }

                    return (
                        <Link
                            key={`${link.label}-${index}`}
                            href={link.url}
                            preserveScroll
                            aria-current={link.active ? 'page' : undefined}
                            className={`inline-flex min-h-11 min-w-11 items-center justify-center gap-1 rounded-full border px-3 py-2 text-xs font-semibold transition outline-none focus-visible:ring-3 focus-visible:ring-brand/40 sm:px-4 ${
                                link.active
                                    ? 'border-brand bg-brand text-white shadow-sm'
                                    : 'border-slate-200 bg-white text-slate-600 hover:border-brand hover:text-brand'
                            }`}
                        >
                            {content}
                        </Link>
                    );
                })}
            </nav>
        </div>
    );
}

export default function Divisions({ divisions, pagination }: DivisionsProps) {
    const [selectedMember, setSelectedMember] = useState<PublicMember | null>(
        null,
    );
    const openerRef = useRef<HTMLButtonElement | null>(null);

    const handleSelectMember = (
        member: PublicMember,
        trigger: HTMLButtonElement,
    ): void => {
        openerRef.current = trigger;
        setSelectedMember(member);
    };

    return (
        <>
            <SeoHead title="Divisi" />

            <div className="bg-white py-8 sm:py-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <FadeUp immediate>
                        <PageHeading
                            eyebrow="Struktur & Tata Kelola"
                            eyebrowIcon={
                                <Layers
                                    aria-hidden="true"
                                    className="size-3.5"
                                />
                            }
                            title="Divisi & Susunan Pengurus"
                            description="Seluruh divisi diurutkan berdasarkan hierarki tata kelola organisasi beserta anggota ikhwan dan akhwat yang tergabung di dalamnya."
                            className="mb-8 sm:mb-12"
                            actions={
                                <Link
                                    href={membersIndex.url()}
                                    className="inline-flex min-h-11 items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-800 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40 sm:px-5 sm:py-2.5"
                                >
                                    <span>Lihat Direktori Anggota</span>
                                    <Users
                                        aria-hidden="true"
                                        className="size-3.5"
                                    />
                                </Link>
                            }
                        />
                    </FadeUp>

                    {divisions.length === 0 ? (
                        <div className="rounded-3xl border border-dashed border-slate-200 p-12 text-center">
                            <p className="text-sm text-ink-muted">
                                Belum ada data divisi yang ditambahkan.
                            </p>
                        </div>
                    ) : (
                        <>
                            <div className="space-y-6 sm:space-y-10">
                                {divisions.map((division, divisionIndex) => {
                                    const headingId = `divisi-${division.id}-heading`;

                                    return (
                                        <FadeUp
                                            key={division.id}
                                            immediate={divisionIndex === 0}
                                            delay={divisionIndex * 80}
                                        >
                                            <section
                                                id={`divisi-${division.id}`}
                                                aria-labelledby={headingId}
                                                className="scroll-mt-24 rounded-2xl border border-slate-200/80 bg-surface p-4 sm:rounded-[2rem] sm:p-8"
                                            >
                                                <div className="mb-4 flex flex-col justify-between gap-3 border-b border-slate-200/70 pb-4 sm:mb-6 sm:flex-row sm:items-center sm:gap-4 sm:pb-6">
                                                    <div className="flex items-start gap-3 sm:items-center sm:gap-4">
                                                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand font-display text-sm font-bold text-white shadow-sm sm:h-12 sm:w-12 sm:rounded-2xl sm:text-base">
                                                            #
                                                            {
                                                                division.sort_order
                                                            }
                                                        </div>
                                                        <div className="min-w-0">
                                                            <span className="block text-[10px] font-semibold tracking-wider text-slate-600 uppercase sm:text-[11px]">
                                                                Urutan Tampilan:{' '}
                                                                {
                                                                    division.sort_order
                                                                }
                                                            </span>
                                                            <h2
                                                                id={headingId}
                                                                className="font-display text-lg leading-snug font-bold text-ink sm:text-2xl"
                                                            >
                                                                {division.name}
                                                            </h2>
                                                        </div>
                                                    </div>
                                                    <span className="self-start rounded-full border border-slate-200 bg-white px-3.5 py-1 text-[11px] font-semibold text-slate-700 sm:self-auto sm:px-4 sm:py-1.5 sm:text-xs">
                                                        {
                                                            division.members
                                                                .length
                                                        }{' '}
                                                        Anggota Tergabung
                                                    </span>
                                                </div>

                                                {division.members.length ===
                                                0 ? (
                                                    <div className="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-8 text-center">
                                                        <Users
                                                            aria-hidden="true"
                                                            className="mx-auto mb-2 size-5 text-slate-300"
                                                        />
                                                        <p className="text-xs text-ink-muted italic sm:text-sm">
                                                            {
                                                                'Belum ada anggota terdaftar pada divisi ini.'
                                                            }
                                                        </p>
                                                    </div>
                                                ) : (
                                                    <div className="grid grid-cols-1 gap-3.5 sm:grid-cols-2 sm:gap-5 lg:grid-cols-4">
                                                        {division.members.map(
                                                            (member) => (
                                                                <MemberCard
                                                                    key={
                                                                        member.id
                                                                    }
                                                                    member={
                                                                        member
                                                                    }
                                                                    variant="compact"
                                                                    onSelect={
                                                                        handleSelectMember
                                                                    }
                                                                />
                                                            ),
                                                        )}
                                                    </div>
                                                )}
                                            </section>
                                        </FadeUp>
                                    );
                                })}
                            </div>
                            <DivisionPaginationControls
                                pagination={pagination}
                            />
                        </>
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
