import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { SeoBreadcrumbItem } from '@/types';

type PublicBreadcrumbsProps = {
    items: SeoBreadcrumbItem[];
    className?: string;
};

/**
 * Public breadcrumb trail backed by trusted server-provided breadcrumb data.
 * Non-current items link to canonical application paths; the final item is
 * exposed as the current page and wraps naturally on narrow viewports.
 */
export default function PublicBreadcrumbs({
    items,
    className,
}: PublicBreadcrumbsProps) {
    if (items.length === 0) {
        return null;
    }

    return (
        <nav aria-label="Breadcrumb" className={cn('min-w-0', className)}>
            <ol className="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-xs text-slate-600 sm:gap-x-2 sm:text-sm">
                {items.map((item, index) => {
                    const isCurrent = index === items.length - 1;

                    return (
                        <li
                            key={`${item.href}-${index}`}
                            className="inline-flex max-w-full min-w-0 items-center gap-1.5 sm:gap-2"
                        >
                            {isCurrent ? (
                                <span
                                    aria-current="page"
                                    className="min-w-0 font-semibold break-words text-ink"
                                >
                                    {item.label}
                                </span>
                            ) : (
                                <>
                                    <Link
                                        href={item.href}
                                        className="inline-flex min-h-11 items-center rounded-sm break-words transition outline-none hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40"
                                    >
                                        {item.label}
                                    </Link>
                                    <ChevronRight
                                        aria-hidden="true"
                                        className="size-3.5 shrink-0 text-slate-400"
                                    />
                                </>
                            )}
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
