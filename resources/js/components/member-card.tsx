import { ArrowUpRight } from 'lucide-react';
import SmartImage from '@/components/smart-image';
import { cn } from '@/lib/utils';
import type { PublicMember } from '@/types';

type MemberCardVariant = 'compact' | 'grid';

type MemberCardProps = {
    member: PublicMember;
    onSelect: (member: PublicMember, trigger: HTMLButtonElement) => void;
    variant?: MemberCardVariant;
    headingLevel?: 'h2' | 'h3';
    className?: string;
    priority?: boolean;
};

type MemberNameHeadingProps = {
    level: 'h2' | 'h3';
    className: string;
    children: string;
};

function MemberNameHeading({
    level,
    className,
    children,
}: MemberNameHeadingProps) {
    if (level === 'h2') {
        return <h2 className={className}>{children}</h2>;
    }

    return <h3 className={className}>{children}</h3>;
}

const genderBadgeClassNames: Record<PublicMember['gender'], string> = {
    male: 'bg-brand-soft text-brand-hover',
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
    headingLevel = 'h3',
    className,
    priority = false,
}: MemberCardProps) {
    if (variant === 'compact') {
        return (
            <article
                className={cn(
                    'group relative w-full rounded-2xl border border-slate-200/70 bg-white p-4 text-left transition-all hover:border-brand/40 hover:shadow-md has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-brand/40',
                    className,
                )}
            >
                <button
                    type="button"
                    onClick={(event) => onSelect(member, event.currentTarget)}
                    aria-haspopup="dialog"
                    aria-label={`Lihat detail profil ${member.name}`}
                    className="absolute inset-0 z-10 w-full cursor-pointer rounded-2xl outline-none"
                />

                <div className="flex items-center gap-3.5">
                    <SmartImage
                        src={member.photo_url}
                        alt={`Foto ${member.name}`}
                        loading={priority ? 'eager' : 'lazy'}
                        fetchPriority={priority ? 'high' : undefined}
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
                        <MemberNameHeading
                            level={headingLevel}
                            className="truncate font-display text-sm font-bold text-ink transition group-hover:text-brand"
                        >
                            {member.name}
                        </MemberNameHeading>
                    </div>
                </div>
                <p className="mt-3 line-clamp-2 text-xs leading-relaxed text-ink-muted">
                    {member.vision_mission}
                </p>
            </article>
        );
    }

    return (
        <article
            className={cn(
                'group relative flex h-full w-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white text-left transition-all duration-300 hover:border-brand/40 hover:shadow-xl hover:shadow-slate-200/50 has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-brand/40 sm:rounded-3xl',
                className,
            )}
        >
            <button
                type="button"
                onClick={(event) => onSelect(member, event.currentTarget)}
                aria-haspopup="dialog"
                aria-label={`Lihat detail profil ${member.name}`}
                className="absolute inset-0 z-10 w-full cursor-pointer rounded-2xl outline-none sm:rounded-3xl"
            />

            <div className="relative aspect-[4/3.6] overflow-hidden bg-[#EEF2F6] sm:aspect-[4/4.2]">
                <SmartImage
                    src={member.photo_url}
                    alt={`Foto ${member.name}`}
                    loading={priority ? 'eager' : 'lazy'}
                    fetchPriority={priority ? 'high' : undefined}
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
                    <MemberNameHeading
                        level={headingLevel}
                        className="mb-2.5 font-display text-base font-bold text-ink transition group-hover:text-brand"
                    >
                        {member.name}
                    </MemberNameHeading>
                    <p className="line-clamp-3 text-xs leading-relaxed text-ink-muted">
                        {member.vision_mission}
                    </p>
                </div>

                <div className="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs font-semibold text-slate-700 transition group-hover:text-brand">
                    <span>Detail Visi &amp; Misi</span>
                    <ArrowUpRight aria-hidden="true" className="size-4" />
                </div>
            </div>
        </article>
    );
}
