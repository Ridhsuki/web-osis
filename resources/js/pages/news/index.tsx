import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    Calendar,
    ChevronLeft,
    ChevronRight,
    Newspaper,
} from 'lucide-react';
import FadeUp from '@/components/fade-up';
import SeoHead from '@/components/seo-head';
import SmartImage from '@/components/smart-image';
import { formatIndonesianDate } from '@/lib/format-date';
import { show as newsShow } from '@/routes/news';
import type { NewsPagination, PublicNewsCard } from '@/types';

type NewsIndexProps = {
    articles: PublicNewsCard[];
    pagination: NewsPagination;
};

function NewsPaginationControls({
    pagination,
}: {
    pagination: NewsPagination;
}) {
    if (pagination.last_page <= 1) {
        return null;
    }

    const lastLinkIndex = pagination.links.length - 1;

    return (
        <div className="mt-10 flex flex-col items-center justify-between gap-4 border-t border-slate-100 pt-6 text-center sm:mt-12 sm:flex-row sm:text-left">
            <p className="text-xs text-ink-muted">
                Menampilkan halaman{' '}
                <span className="font-semibold text-ink">
                    {pagination.current_page}
                </span>{' '}
                dari{' '}
                <span className="font-semibold text-ink">
                    {pagination.last_page}
                </span>{' '}
                (Total {pagination.total} artikel)
            </p>

            <nav
                aria-label="Navigasi halaman berita"
                className="flex flex-wrap items-center justify-center gap-2"
            >
                {pagination.links.map((link, index) => {
                    const isPrevious = index === 0;
                    const isNext = index === lastLinkIndex;

                    if (isPrevious || isNext) {
                        const content = isPrevious ? (
                            <>
                                <ChevronLeft
                                    aria-hidden="true"
                                    className="size-3.5"
                                />
                                <span>{link.label}</span>
                            </>
                        ) : (
                            <>
                                <span>{link.label}</span>
                                <ChevronRight
                                    aria-hidden="true"
                                    className="size-3.5"
                                />
                            </>
                        );

                        if (link.url === null) {
                            return (
                                <span
                                    key={`${link.label}-${index}`}
                                    aria-disabled="true"
                                    className="inline-flex min-h-11 items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-500 select-none"
                                >
                                    {content}
                                </span>
                            );
                        }

                        return (
                            <Link
                                key={`${link.label}-${index}`}
                                href={link.url}
                                className="inline-flex min-h-11 items-center gap-1 rounded-full border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40"
                            >
                                {content}
                            </Link>
                        );
                    }

                    if (link.url === null) {
                        return (
                            <span
                                key={`${link.label}-${index}`}
                                aria-hidden="true"
                                className="px-1.5 text-xs font-semibold text-slate-500"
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
                                className="inline-flex size-11 items-center justify-center rounded-full bg-brand text-xs font-bold text-white shadow-2xs"
                            >
                                {link.label}
                            </span>
                        );
                    }

                    return (
                        <Link
                            key={`${link.label}-${index}`}
                            href={link.url}
                            aria-label={`Halaman ${link.label}`}
                            className="inline-flex size-11 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-600 transition outline-none hover:bg-slate-200 focus-visible:ring-3 focus-visible:ring-brand/40"
                        >
                            {link.label}
                        </Link>
                    );
                })}
            </nav>
        </div>
    );
}

export default function NewsIndex({ articles, pagination }: NewsIndexProps) {
    return (
        <>
            <SeoHead title="Berita" />

            <div className="bg-white py-8 sm:py-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <FadeUp immediate>
                        <div className="mb-8 max-w-2xl sm:mb-12">
                            <div className="mb-3 inline-flex items-center gap-2 rounded-full bg-brand-soft px-3.5 py-1 text-xs font-semibold text-brand-hover">
                                <Newspaper
                                    aria-hidden="true"
                                    className="size-3.5"
                                />
                                <span>Warta &amp; Artikel</span>
                            </div>
                            <h1 className="mb-2.5 font-display text-2xl font-extrabold tracking-tight text-ink sm:mb-3 sm:text-4xl">
                                Berita &amp; Informasi Terkini
                            </h1>
                            <p className="text-xs leading-relaxed text-ink-muted sm:text-base">
                                Ikuti perkembangan kegiatan, rilis kajian, dan
                                laporan program pengabdian masyarakat yang
                                diurutkan berdasarkan tanggal publikasi terbaru.
                            </p>
                        </div>
                    </FadeUp>

                    {articles.length === 0 ? (
                        <div className="rounded-3xl border border-dashed border-slate-200 p-10 text-center sm:p-14">
                            <Newspaper
                                aria-hidden="true"
                                className="mx-auto mb-3 size-6 text-slate-300"
                            />
                            <p className="mb-1 font-display text-base font-bold text-ink">
                                Belum ada berita yang dipublikasikan
                            </p>
                            <p className="text-xs text-ink-muted sm:text-sm">
                                Warta kegiatan dan informasi terbaru OSIS akan
                                tampil di sini setelah artikel diterbitkan.
                            </p>
                        </div>
                    ) : (
                        <>
                            <div className="grid grid-cols-1 gap-5 sm:gap-7 md:grid-cols-2">
                                {articles.map((article, idx) => (
                                    <FadeUp
                                        key={article.id}
                                        immediate={idx === 0}
                                        delay={idx * 75}
                                        className="h-full"
                                    >
                                        <Link
                                            href={newsShow.url(article.slug)}
                                            className="group flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white transition-all duration-300 outline-none hover:border-brand/40 hover:shadow-xl hover:shadow-slate-200/50 focus-visible:ring-3 focus-visible:ring-brand/40 sm:rounded-3xl"
                                        >
                                            <article className="flex h-full flex-col">
                                                <div className="aspect-[16/9] overflow-hidden bg-slate-100">
                                                    <SmartImage
                                                        src={article.image_url}
                                                        alt={article.title}
                                                        loading={
                                                            idx === 0
                                                                ? 'eager'
                                                                : 'lazy'
                                                        }
                                                        fetchPriority={
                                                            idx === 0
                                                                ? 'high'
                                                                : undefined
                                                        }
                                                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                                    />
                                                </div>
                                                <div className="flex flex-1 flex-col justify-between p-5 sm:p-7">
                                                    <div>
                                                        <div className="mb-2.5 flex items-center gap-2 text-xs font-medium text-slate-500 sm:mb-3">
                                                            <Calendar
                                                                aria-hidden="true"
                                                                className="size-3.5 text-brand"
                                                            />
                                                            <time
                                                                dateTime={
                                                                    article.published_date
                                                                }
                                                            >
                                                                {formatIndonesianDate(
                                                                    article.published_date,
                                                                )}
                                                            </time>
                                                        </div>
                                                        <h2 className="mb-2.5 font-display text-lg leading-snug font-bold text-ink transition group-hover:text-brand sm:mb-3 sm:text-xl">
                                                            {article.title}
                                                        </h2>
                                                        <p className="line-clamp-3 text-xs leading-relaxed text-ink-muted sm:text-sm">
                                                            {article.excerpt}
                                                        </p>
                                                    </div>

                                                    <div className="mt-5 flex items-center justify-between border-t border-slate-100 pt-3.5 sm:mt-6 sm:pt-4">
                                                        <span className="text-xs font-semibold text-brand group-hover:underline">
                                                            Baca Selengkapnya
                                                        </span>
                                                        <span className="flex size-8 items-center justify-center rounded-full bg-brand-soft text-brand transition group-hover:bg-brand group-hover:text-white">
                                                            <ArrowRight
                                                                aria-hidden="true"
                                                                className="size-4"
                                                            />
                                                        </span>
                                                    </div>
                                                </div>
                                            </article>
                                        </Link>
                                    </FadeUp>
                                ))}
                            </div>

                            <NewsPaginationControls pagination={pagination} />
                        </>
                    )}
                </div>
            </div>
        </>
    );
}
