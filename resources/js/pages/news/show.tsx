import { Link, usePage } from '@inertiajs/react';
import { Calendar, ChevronLeft } from 'lucide-react';
import FadeUp from '@/components/fade-up';
import PublicBreadcrumbs from '@/components/public-breadcrumbs';
import SeoHead from '@/components/seo-head';
import SmartImage from '@/components/smart-image';
import { formatIndonesianDate } from '@/lib/format-date';
import { index as newsIndex, show as newsShow } from '@/routes/news';
import type { PublicNewsCard, PublicNewsDetail } from '@/types';

type NewsShowProps = {
    article: PublicNewsDetail;
    relatedArticles: PublicNewsCard[];
};

export default function NewsShow({ article, relatedArticles }: NewsShowProps) {
    const { seo } = usePage().props;
    const breadcrumbs = seo?.breadcrumbs ?? [];

    return (
        <>
            <SeoHead title={article.title} />

            <div className="bg-white py-10 sm:py-16">
                <div className="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
                    <PublicBreadcrumbs items={breadcrumbs} className="mb-4" />

                    <Link
                        href={newsIndex.url()}
                        className="mb-8 inline-flex min-h-11 items-center gap-2 rounded-full bg-surface px-4 py-2 text-xs font-semibold text-slate-700 transition outline-none hover:bg-brand-soft hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40"
                    >
                        <ChevronLeft aria-hidden="true" className="size-4" />
                        <span>Kembali ke Daftar Berita</span>
                    </Link>

                    <FadeUp immediate>
                        <article>
                            <div className="mb-3 flex items-center gap-2 text-xs font-semibold text-brand">
                                <Calendar
                                    aria-hidden="true"
                                    className="size-4"
                                />
                                <span>
                                    Dipublikasikan pada{' '}
                                    <time dateTime={article.published_date}>
                                        {formatIndonesianDate(
                                            article.published_date,
                                        )}
                                    </time>
                                </span>
                            </div>

                            <h1 className="mb-6 font-display text-2xl leading-tight font-extrabold tracking-tight text-ink sm:text-4xl">
                                {article.title}
                            </h1>

                            <div className="mb-8 aspect-[16/9] overflow-hidden rounded-[2rem] bg-slate-100 shadow-sm">
                                <SmartImage
                                    src={article.image_url}
                                    alt={article.title}
                                    loading="eager"
                                    fetchPriority="high"
                                    className="h-full w-full object-cover"
                                />
                            </div>

                            <div className="max-w-none text-sm leading-relaxed whitespace-pre-line text-slate-700 sm:text-base sm:leading-7">
                                {article.content}
                            </div>
                        </article>
                    </FadeUp>

                    {relatedArticles.length > 0 && (
                        <FadeUp delay={90}>
                            <aside
                                aria-labelledby="related-articles-heading"
                                className="mt-14 border-t border-slate-100 pt-10"
                            >
                                <h2
                                    id="related-articles-heading"
                                    className="mb-5 font-display text-lg font-bold text-ink"
                                >
                                    Artikel Lainnya
                                </h2>
                                <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                    {relatedArticles.map((related) => (
                                        <Link
                                            key={related.id}
                                            href={newsShow.url(related.slug)}
                                            className="group block rounded-2xl border border-slate-200/80 transition outline-none hover:border-brand/40 focus-visible:ring-3 focus-visible:ring-brand/40"
                                        >
                                            <article className="flex items-center gap-4 p-4">
                                                <SmartImage
                                                    src={related.image_url}
                                                    alt={related.title}
                                                    className="h-16 w-20 shrink-0 rounded-xl object-cover"
                                                />
                                                <div className="min-w-0">
                                                    <p className="mb-1 text-[11px] text-slate-600">
                                                        <time
                                                            dateTime={
                                                                related.published_date
                                                            }
                                                        >
                                                            {formatIndonesianDate(
                                                                related.published_date,
                                                            )}
                                                        </time>
                                                    </p>
                                                    <h3 className="line-clamp-2 font-display text-sm font-bold text-ink transition group-hover:text-brand">
                                                        {related.title}
                                                    </h3>
                                                </div>
                                            </article>
                                        </Link>
                                    ))}
                                </div>
                            </aside>
                        </FadeUp>
                    )}
                </div>
            </div>
        </>
    );
}
