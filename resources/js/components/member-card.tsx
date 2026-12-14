import { ArrowUpRight } from 'lucide-react';
import SmartImage from '@/components/smart-image';
import { cn } from '@/lib/utils';
import type { PublicMember } from '@/types';

type MemberCardVariant = 'compact' | 'grid';

type MemberCardProps = {
    member: PublicMember;
    onSelect: (member: PublicMember, trigger: HTMLButtonElement) => void;
    variant?: MemberCardVariant;
    className?: string;
};

const genderBadgeClassNames: Record<PublicMember['gender'], string> = {
    male: 'bg-brand-soft text-brand',
    female: 'bg-slate-100 text-slate-700',
};

const gridGenderBadgeClassNames: Record<PublicMember['gender'], string> = {
    male: 'bg-brand text-white',
    female: 'bg-white/95 text-slate-800',
};

/**
 * Reusable member card for the Divisi page and the Anggota directory. The
 * component owns no filtering or search state; the parent decides which
 * members to render and how to present the selected member.
 */
export default function MemberCard({
    member,
    onSelect,
    variant = 'grid',
    className,
}: MemberCardProps) {
    if (variant === 'compact') {
        return (
            <button
                type="button"
                onClick={(event) => onSelect(member, event.currentTarget)}
                aria-haspopup="dialog"
                className={cn(
                    'group w-full cursor-pointer rounded-2xl border border-slate-200/70 bg-white p-4 text-left transition-all outline-none hover:border-brand/40 hover:shadow-md focus-visible:ring-3 focus-visible:ring-brand/40',
                    className,
                )}
            >
                <div className="flex items-center gap-3.5">
                    <SmartImage
                        src={member.photo_url}
                        alt={`Foto ${member.name}`}
                        className="h-14 w-14 shrink-0 rounded-2xl object-cover object-top"
                    />
                    <div className="min-w-0">
                        <span
                            className={cn(
                                'mb-1 inline-block rounded-full px-2.5 py-0.5 text-[10px] font-semibold tracking-wide uppercase',
                                genderBadgeClassNames[member.gender],
                            )}
                        >
                            {member.gender_label}
                        </span>
                        <h3 className="truncate font-display text-sm font-bold text-ink transition group-hover:text-brand">
                            {member.name}
                        </h3>
                    </div>
                </div>
                <p className="mt-3 line-clamp-2 text-xs leading-relaxed text-ink-muted">
                    {member.vision_mission}
                </p>
            </button>
        );
    }

    return (
        <button
            type="button"
            onClick={(event) => onSelect(member, event.currentTarget)}
            aria-haspopup="dialog"
            className={cn(
                'group flex h-full w-full cursor-pointer flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white text-left transition-all duration-300 outline-none hover:border-brand/40 hover:shadow-xl hover:shadow-slate-200/50 focus-visible:ring-3 focus-visible:ring-brand/40 sm:rounded-3xl',
                className,
            )}
        >
            <div className="relative aspect-[4/3.6] overflow-hidden bg-[#EEF2F6] sm:aspect-[4/4.2]">
                <SmartImage
                    src={member.photo_url}
                    alt={`Foto ${member.name}`}
                    className="h-full w-full object-cover object-top transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                />
                <span
                    className={cn(
                        'absolute top-3 left-3 rounded-full px-3 py-1 text-[10px] font-bold tracking-wider uppercase shadow-2xs',
                        gridGenderBadgeClassNames[member.gender],
                    )}
                >
                    {member.gender_label}
                </span>
            </div>

            <div className="flex flex-1 flex-col justify-between p-5">
                <div>
                    <p className="mb-1 text-[11px] font-semibold text-brand">
                        {member.division_name}
                    </p>
                    <h3 className="mb-2.5 font-display text-base font-bold text-ink transition group-hover:text-brand">
                        {member.name}
                    </h3>
                    <p className="line-clamp-3 text-xs leading-relaxed text-ink-muted">
                        {member.vision_mission}
                    </p>
                </div>

                <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs font-semibold text-slate-700 transition group-hover:text-brand">
                    <span>Detail Visi &amp; Misi</span>
                    <ArrowUpRight aria-hidden="true" className="size-4" />
                </div>
            </div>
        </button>
    );
}
