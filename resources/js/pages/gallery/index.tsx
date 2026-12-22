import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    ChevronLeft,
    ChevronRight,
    Image as ImageIcon,
    Maximize2,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import FadeUp from '@/components/fade-up';
import GalleryLightbox from '@/components/gallery-lightbox';
import SeoHead from '@/components/seo-head';
import SmartImage from '@/components/smart-image';
import { index as newsIndex } from '@/routes/news';
import type { GalleryPagination, PublicGalleryItem } from '@/types';

type GalleryIndexProps = {
    items: PublicGalleryItem[];
    pagination: GalleryPagination;
};

function GalleryPaginationControls({
    pagination,
}: {
    pagination: GalleryPagination;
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
                (Total {pagination.total} foto)
            </p>

            <nav
                aria-label="Navigasi halaman galeri"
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
                                className="inline-flex min-h-11 items-center gap-1 rounded-full border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40 motion-reduce:transition-none"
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
                            className="inline-flex size-11 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-600 transition outline-none hover:bg-slate-200 focus-visible:ring-3 focus-visible:ring-brand/40 motion-reduce:transition-none"
                        >
                            {link.label}
                        </Link>
                    );
                })}
            </nav>
        </div>
    );
}

export default function GalleryIndex({ items, pagination }: GalleryIndexProps) {
    const [selectedIndex, setSelectedIndex] = useState<number | null>(null);
    const openerRef = useRef<HTMLButtonElement | null>(null);

    useEffect(() => {
        setSelectedIndex(null);
        openerRef.current = null;
    }, [items]);

    const handleOpenLightbox = (
        index: number,
        trigger: HTMLButtonElement,
    ): void => {
        openerRef.current = trigger;
        setSelectedIndex(index);
    };

    return (
        <>
            <SeoHead title="Galeri" />

            <div className="bg-white py-8 sm:py-16">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <FadeUp immediate>
                        <div className="mb-8 max-w-2xl sm:mb-12">
                            <div className="mb-3 inline-flex items-center gap-2 rounded-full bg-brand-soft px-3.5 py-1 text-xs font-semibold text-brand-hover">
                                <ImageIcon
                                    aria-hidden="true"
                                    className="size-3.5"
                                />
                                <span>Arsip Visual</span>
                            </div>
                            <h1 className="mb-2.5 font-display text-2xl font-extrabold tracking-tight text-ink sm:mb-3 sm:text-4xl">
                                Galeri Dokumentasi Kegiatan
                            </h1>
                            <p className="text-xs leading-relaxed text-ink-muted sm:text-base">
                                Kumpulan momen kebersamaan, forum intelektual,
                                dan aksi sosial organisasi. Klik pada foto mana
                                pun untuk membuka pratinjau layar penuh
                                (Lightbox).
                            </p>
                            <Link
                                href={newsIndex.url()}
                                className="mt-3 inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-brand transition outline-none hover:text-brand-hover focus-visible:ring-3 focus-visible:ring-brand/40 motion-reduce:transition-none sm:text-sm"
                            >
                                <span>Baca berita kegiatan terbaru</span>
                                <ArrowRight
                                    aria-hidden="true"
                                    className="size-3.5"
                                />
                            </Link>
                        </div>
                    </FadeUp>

                    {items.length === 0 ? (
                        <div className="rounded-3xl border border-dashed border-slate-200 p-10 text-center sm:p-14">
                            <ImageIcon
                                aria-hidden="true"
                                className="mx-auto mb-3 size-6 text-slate-300"
                            />
                            <p className="mb-1 font-display text-base font-bold text-ink">
                                Belum ada foto dokumentasi di galeri
                            </p>
                            <p className="text-xs text-ink-muted sm:text-sm">
                                Dokumentasi kegiatan dan momen OSIS akan tampil
                                di sini setelah foto ditambahkan.
                            </p>
                        </div>
                    ) : (
                        <>
                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-6 lg:grid-cols-3">
                                {items.map((item, index) => (
                                    <FadeUp
                                        key={item.id}
                                        immediate={index === 0}
                                        delay={(index % 3) * 75}
                                        className="h-full"
                                    >
                                        <article className="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-slate-200/80 bg-white transition-all duration-300 hover:border-brand/40 hover:shadow-xl hover:shadow-slate-200/50 has-[:focus-visible]:ring-3 has-[:focus-visible]:ring-brand/40 motion-reduce:transition-none sm:rounded-3xl">
                                            <button
                                                type="button"
                                                onClick={(event) =>
                                                    handleOpenLightbox(
                                                        index,
                                                        event.currentTarget,
                                                    )
                                                }
                                                aria-haspopup="dialog"
                                                aria-label={`Buka pratinjau foto ${item.alt}`}
                                                className="absolute inset-0 z-10 w-full cursor-pointer rounded-2xl outline-none sm:rounded-3xl"
                                            />

                                            <div className="relative aspect-[4/3] overflow-hidden bg-slate-100">
                                                <SmartImage
                                                    src={item.image_url}
                                                    alt={item.alt}
                                                    loading={
                                                        index === 0
                                                            ? 'eager'
                                                            : 'lazy'
                                                    }
                                                    fetchPriority={
                                                        index === 0
                                                            ? 'high'
                                                            : undefined
                                                    }
                                                    className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:scale-100"
                                                />
                                                <div
                                                    aria-hidden="true"
                                                    className="pointer-events-none absolute top-3 right-3 flex size-11 items-center justify-center rounded-full bg-white text-slate-800 opacity-0 shadow-sm transition group-hover:opacity-100 group-has-[:focus-visible]:opacity-100 motion-reduce:transition-none"
                                                >
                                                    <Maximize2 className="size-4" />
                                                </div>
                                            </div>

                                            <div className="flex flex-1 flex-col p-5">
                                                <h2 className="mb-1.5 font-display text-base font-bold text-ink transition group-hover:text-brand motion-reduce:transition-none">
                                                    {item.title}
                                                </h2>
                                                {item.description.trim() !==
                                                    '' && (
                                                    <p className="line-clamp-2 text-xs leading-relaxed text-ink-muted">
                                                        {item.description}
                                                    </p>
                                                )}
                                            </div>
                                        </article>
                                    </FadeUp>
                                ))}
                            </div>

                            <GalleryPaginationControls
                                pagination={pagination}
                            />
                        </>
                    )}
                </div>
            </div>

            <GalleryLightbox
                items={items}
                selectedIndex={selectedIndex}
                onClose={() => setSelectedIndex(null)}
                onSelectIndex={setSelectedIndex}
                returnFocusTo={openerRef.current}
            />
        </>
    );
}
