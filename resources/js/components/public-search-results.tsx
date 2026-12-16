import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import { useId } from 'react';
import SmartImage from '@/components/smart-image';
import { cn } from '@/lib/utils';
import type { PublicSearchResults as PublicSearchResultsData } from '@/types';

type PublicSearchResultsProps = {
    query: string;
    results: PublicSearchResultsData;
    onSelectResult: () => void;
    variant?: 'desktop' | 'mobile';
};

/**
 * Shared grouped search results list rendered inside both the desktop search
 * popover and the mobile search drawer.
 */
export default function PublicSearchResults({
    query,
    results,
    onSelectResult,
    variant = 'desktop',
}: PublicSearchResultsProps) {
    const baseId = useId();
    const isMobile = variant === 'mobile';

    if (!results.hasResults) {
        return (
            <p className="py-3 text-center text-slate-500">
                Tidak ditemukan hasil untuk &ldquo;{query.trim()}&rdquo;
            </p>
        );
    }

    const divisionHeadingId = `${baseId}-divisions`;
    const memberHeadingId = `${baseId}-members`;
    const newsHeadingId = `${baseId}-news`;

    return (
        <div
            className={cn('space-y-3', !isMobile && 'max-h-80 overflow-y-auto')}
        >
            {results.divisions.length > 0 && (
                <div>
                    <p
                        id={divisionHeadingId}
                        className="px-2 pb-1 text-[10px] font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        Divisi
                    </p>
                    <ul
                        aria-labelledby={divisionHeadingId}
                        className="space-y-1"
                    >
                        {results.divisions.map((division) => (
                            <li key={`div-${division.id}`}>
                                <Link
                                    href={division.url}
                                    onClick={onSelectResult}
                                    className={cn(
                                        'flex min-h-11 w-full items-center justify-between rounded-xl text-left transition outline-none hover:bg-brand-soft hover:text-brand focus-visible:ring-2 focus-visible:ring-brand/40',
                                        isMobile
                                            ? 'bg-white px-3 py-2 font-semibold text-slate-800'
                                            : 'px-2.5 py-2 text-slate-800',
                                    )}
                                >
                                    <span className="truncate font-medium">
                                        {division.name}
                                    </span>
                                    <ArrowUpRight
                                        aria-hidden="true"
                                        className="size-3.5 shrink-0 text-brand"
                                    />
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {results.members.length > 0 && (
                <div>
                    <p
                        id={memberHeadingId}
                        className="px-2 pb-1 text-[10px] font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        Anggota
                    </p>
                    <ul aria-labelledby={memberHeadingId} className="space-y-1">
                        {results.members.map((member) => (
                            <li key={`mem-${member.id}`}>
                                <Link
                                    href={member.url}
                                    onClick={onSelectResult}
                                    className={cn(
                                        'flex min-h-11 w-full items-center gap-2.5 rounded-xl text-left transition outline-none hover:bg-brand-soft focus-visible:ring-2 focus-visible:ring-brand/40',
                                        isMobile
                                            ? 'bg-white px-3 py-2'
                                            : 'px-2.5 py-1.5',
                                    )}
                                >
                                    <SmartImage
                                        src={member.photo_url}
                                        alt=""
                                        className="size-7 shrink-0 rounded-full object-cover object-top"
                                    />
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate font-semibold text-slate-800">
                                            {member.name}
                                        </span>
                                        <span className="block text-[11px] text-slate-500">
                                            {member.gender_label}
                                        </span>
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            {results.news.length > 0 && (
                <div>
                    <p
                        id={newsHeadingId}
                        className="px-2 pb-1 text-[10px] font-semibold tracking-wider text-slate-500 uppercase"
                    >
                        Berita
                    </p>
                    <ul aria-labelledby={newsHeadingId} className="space-y-1">
                        {results.news.map((article) => (
                            <li key={`news-${article.id}`}>
                                <Link
                                    href={article.url}
                                    onClick={onSelectResult}
                                    className={cn(
                                        'flex min-h-11 w-full items-center rounded-xl text-left font-medium text-slate-700 transition outline-none hover:bg-brand-soft hover:text-brand-hover focus-visible:ring-2 focus-visible:ring-brand/40',
                                        isMobile
                                            ? 'bg-white px-3 py-2'
                                            : 'px-2.5 py-2',
                                    )}
                                >
                                    <span className="truncate">
                                        {article.title}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}
