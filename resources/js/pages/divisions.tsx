import { Head } from '@inertiajs/react';
import { Users } from 'lucide-react';
import { useRef, useState } from 'react';
import FadeUp from '@/components/fade-up';
import MemberCard from '@/components/member-card';
import MemberDetailModal from '@/components/member-detail-modal';
import PageHeading from '@/components/page-heading';
import type { PublicMember } from '@/types';

type DivisionPayload = {
    id: number;
    name: string;
    sort_order: number;
    members: PublicMember[];
};

type DivisionsProps = {
    divisions: DivisionPayload[];
};

export default function Divisions({ divisions }: DivisionsProps) {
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
            <Head title="Divisi" />

            <div className="bg-white py-8 sm:py-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <PageHeading
                        eyebrow="Struktur & Tata Kelola"
                        title="Divisi & Susunan Pengurus"
                        description="Seluruh divisi diurutkan berdasarkan hierarki tata kelola organisasi beserta anggota ikhwan dan akhwat yang tergabung di dalamnya."
                        className="mb-8 sm:mb-12"
                    />

                    {divisions.length === 0 ? (
                        <div className="rounded-3xl border border-dashed border-slate-200 p-12 text-center">
                            <p className="text-sm text-ink-muted">
                                Belum ada data divisi yang ditambahkan.
                            </p>
                        </div>
                    ) : (
                        <div className="space-y-6 sm:space-y-10">
                            {divisions.map((division, divisionIndex) => {
                                const headingId = `divisi-${division.id}-heading`;

                                return (
                                    <FadeUp
                                        key={division.id}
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
                                                        #{division.sort_order}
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
                                                    {division.members.length}{' '}
                                                    Anggota Tergabung
                                                </span>
                                            </div>

                                            {division.members.length === 0 ? (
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
                                                                key={member.id}
                                                                member={member}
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
