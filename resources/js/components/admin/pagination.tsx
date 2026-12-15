import { Link } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export type PaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

export type PaginationMeta = {
    current_page: number;
    last_page: number;
    per_page?: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

export type PaginationProps = {
    pagination: PaginationMeta;
    itemLabel: string;
    ariaLabel?: string;
    previousLabel?: string;
    nextLabel?: string;
    preserveQuery?: boolean;
    preserveScroll?: boolean;
    extraQuery?: Record<string, string | number | null | undefined>;
    className?: string;
};

function normalizeLinkLabel(
    label: string,
    index: number,
    totalLinks: number,
    previousLabel: string,
    nextLabel: string,
): string {
    const trimmed = label.trim();

    if (
        index === 0 &&
        (trimmed === 'Sebelumnya' ||
            trimmed === 'Previous' ||
            trimmed.includes('Previous'))
    ) {
        return previousLabel;
    }

    if (
        index === totalLinks - 1 &&
        (trimmed === 'Berikutnya' ||
            trimmed === 'Next' ||
            trimmed.includes('Next'))
    ) {
        return nextLabel;
    }

    return trimmed;
}

/**
 * Append active query parameters (such as search or filters) onto pagination URLs
 * without overwriting the target link's page parameter or existing query values.
 */
export function resolvePaginationUrl(
    rawUrl: string,
    preserveQuery: boolean,
    extraQuery?: Record<string, string | number | null | undefined>,
): string {
    if (!preserveQuery && extraQuery === undefined) {
        return rawUrl;
    }

    try {
        const isAbsolute = /^https?:\/\//i.test(rawUrl);
        const base =
            typeof window !== 'undefined'
                ? window.location.origin
                : 'http://localhost';
        const targetUrl = new URL(rawUrl, base);

        if (preserveQuery && typeof window !== 'undefined') {
            const currentParams = new URLSearchParams(window.location.search);

            currentParams.forEach((value, key) => {
                if (key !== 'page' && !targetUrl.searchParams.has(key)) {
                    targetUrl.searchParams.set(key, value);
                }
            });
        }

        if (extraQuery !== undefined) {
            Object.entries(extraQuery).forEach(([key, value]) => {
                if (
                    key !== 'page' &&
                    value !== null &&
                    value !== undefined &&
                    value !== '' &&
                    !targetUrl.searchParams.has(key)
                ) {
                    targetUrl.searchParams.set(key, String(value));
                }
            });
        }

        return isAbsolute
            ? targetUrl.toString()
            : `${targetUrl.pathname}${targetUrl.search}${targetUrl.hash}`;
    } catch {
        return rawUrl;
    }
}

/**
 * Accessible Inertia pagination bar with Indonesian range summary,
 * active page indicator, disabled previous/next states, and query preservation.
 */
export function Pagination({
    pagination,
    itemLabel,
    ariaLabel = 'Navigasi halaman',
    previousLabel = 'Sebelumnya',
    nextLabel = 'Berikutnya',
    preserveQuery = true,
    preserveScroll = true,
    extraQuery,
    className,
}: PaginationProps) {
    if (pagination.last_page <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={ariaLabel}
            className={cn(
                'flex max-w-full flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-4 sm:px-6',
                className,
            )}
        >
            <p className="text-xs text-slate-500">
                Menampilkan{' '}
                <span className="font-semibold text-slate-800">
                    {pagination.from ?? 0}&ndash;{pagination.to ?? 0}
                </span>{' '}
                dari{' '}
                <span className="font-semibold text-slate-800">
                    {pagination.total}
                </span>{' '}
                {itemLabel}
            </p>

            <div className="flex max-w-full flex-wrap items-center gap-1.5">
                {pagination.links.map((link, itemIndex) => {
                    const label = normalizeLinkLabel(
                        link.label,
                        itemIndex,
                        pagination.links.length,
                        previousLabel,
                        nextLabel,
                    );

                    if (link.url === null) {
                        const isEllipsis = label === '...';

                        return (
                            <span
                                key={`${label}-${itemIndex}`}
                                aria-hidden={isEllipsis ? true : undefined}
                                aria-disabled={!isEllipsis ? true : undefined}
                                className="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-500 select-none"
                            >
                                {label}
                            </span>
                        );
                    }

                    if (link.active) {
                        return (
                            <span
                                key={`${label}-${itemIndex}`}
                                aria-current="page"
                                className="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full bg-brand px-3 py-2 text-xs font-semibold text-white shadow-2xs"
                            >
                                {label}
                            </span>
                        );
                    }

                    const resolvedUrl = resolvePaginationUrl(
                        link.url,
                        preserveQuery,
                        extraQuery,
                    );

                    return (
                        <Link
                            key={`${label}-${itemIndex}`}
                            href={resolvedUrl}
                            preserveScroll={preserveScroll}
                            className="inline-flex min-h-11 min-w-11 items-center justify-center rounded-full border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40"
                        >
                            {label}
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
