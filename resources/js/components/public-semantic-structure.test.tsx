import type { ReactElement, ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { afterEach, describe, expect, it, vi } from 'vitest';
import FadeUp from '@/components/fade-up';
import PublicLayout from '@/layouts/public-layout';
import Divisions from '@/pages/divisions';
import GalleryIndex from '@/pages/gallery/index';
import Home from '@/pages/home';
import Members from '@/pages/members';
import NewsIndex from '@/pages/news/index';
import NewsShow from '@/pages/news/show';
import type {
    PublicGalleryItem,
    PublicMember,
    PublicNewsCard,
    PublicNewsDetail,
    SeoMetadata,
} from '@/types';

const appName = 'OSIS SMP Baitul Quran Yogyakarta';

const pageState = vi.hoisted(() => ({
    url: '/',
    props: {} as Record<string, unknown>,
}));

vi.mock('@inertiajs/react', () => ({
    Head: () => null,
    Link: ({
        href,
        children,
        className,
        prefetch: _prefetch,
        ...rest
    }: {
        href: string | { url: string };
        children: ReactNode;
        className?: string;
        prefetch?: boolean | string | string[];
        [key: string]: unknown;
    }) => {
        const resolvedHref = typeof href === 'string' ? href : href.url;

        return (
            <a href={resolvedHref} className={className} {...rest}>
                {children}
            </a>
        );
    },
    router: {
        get: vi.fn(),
        visit: vi.fn(),
    },
    usePage: () => pageState,
}));

vi.mock('@/components/ui/dialog', () => ({
    Dialog: ({
        open,
        children,
    }: {
        open: boolean;
        onOpenChange?: (open: boolean) => void;
        children: ReactNode;
    }) => <div data-open={String(open)}>{open ? children : null}</div>,
    DialogContent: ({
        children,
        showCloseButton: _showCloseButton,
    }: {
        children: ReactNode;
        showCloseButton?: boolean;
        [key: string]: unknown;
    }) => (
        <div role="dialog" data-show-close={String(_showCloseButton ?? true)}>
            {children}
        </div>
    ),
    DialogTitle: ({
        children,
        className,
    }: {
        children: ReactNode;
        className?: string;
    }) => <h2 className={className}>{children}</h2>,
    DialogDescription: ({
        children,
        className,
    }: {
        children: ReactNode;
        className?: string;
    }) => <p className={className}>{children}</p>,
}));

afterEach(() => {
    vi.clearAllMocks();
});

function makeSeo(overrides: Partial<SeoMetadata> = {}): SeoMetadata {
    return {
        title: 'Beranda',
        full_title: `Beranda - ${appName}`,
        description: 'Deskripsi halaman publik.',
        robots: 'index, follow',
        canonical: 'https://osis.smpbq.sch.id/',
        og: null,
        twitter: null,
        breadcrumbs: [],
        ...overrides,
    };
}

function renderPublicPage(
    element: ReactElement,
    options: {
        url?: string;
        props?: Record<string, unknown>;
    } = {},
): string {
    pageState.url = options.url ?? '/';
    pageState.props = {
        name: appName,
        auth: { user: null },
        seo: makeSeo(),
        ...options.props,
    };

    return renderToStaticMarkup(<PublicLayout>{element}</PublicLayout>);
}

function countOpeningTag(html: string, tag: string): number {
    return (html.match(new RegExp(`<${tag}(?=[\\s>])`, 'g')) ?? []).length;
}

function headingLevels(html: string): number[] {
    return Array.from(html.matchAll(/<h([1-6])(?=[\s>])/g), (match) =>
        Number(match[1]),
    );
}

function extractHrefs(html: string): string[] {
    return Array.from(html.matchAll(/href="([^"]*)"/g), (match) => match[1]);
}

function expectNoNestedLandmark(html: string, tag: string): void {
    const tokens = html.match(new RegExp(`<\\/?${tag}(?=[\\s>])`, 'g')) ?? [];
    let depth = 0;

    for (const token of tokens) {
        if (token.startsWith('</')) {
            depth -= 1;
        } else {
            expect(depth).toBe(0);
            depth += 1;
        }
    }

    expect(depth).toBe(0);
}

function expectPublicPageStructure(html: string): void {
    expect(countOpeningTag(html, 'main')).toBe(1);
    expect(countOpeningTag(html, 'header')).toBe(1);
    expect(countOpeningTag(html, 'footer')).toBe(1);
    expect(html).toContain('id="main-content"');
    expect(html).toContain('aria-label="Navigasi utama"');
    expect(html).toContain('aria-label="Navigasi footer"');
    expectNoNestedLandmark(html, 'main');
    expectNoNestedLandmark(html, 'nav');

    const levels = headingLevels(html);

    expect(levels.filter((level) => level === 1)).toHaveLength(1);
    expect(levels[0]).toBe(1);

    for (let index = 1; index < levels.length; index += 1) {
        expect(levels[index] - levels[index - 1]).toBeLessThanOrEqual(1);
    }

    const hrefs = extractHrefs(html);

    expect(hrefs.every((href) => href !== '')).toBe(true);

    for (const href of hrefs) {
        expect(href.startsWith('/admin')).toBe(false);
        expect(href.startsWith('/login')).toBe(false);
        expect(href.startsWith('/settings')).toBe(false);
    }
}

function makeMember(overrides: Partial<PublicMember> = {}): PublicMember {
    return {
        id: 1,
        division_id: 1,
        name: 'Santri Rahasia',
        gender: 'male',
        gender_label: 'Ikhwan',
        photo_url: '/images/member.jpg',
        vision_mission: 'Misi pribadi rahasia.',
        division_name: 'Divisi Humas',
        registered_at_label: '1 Januari 2026',
        ...overrides,
    };
}

function makeNewsCard(overrides: Partial<PublicNewsCard> = {}): PublicNewsCard {
    return {
        id: 1,
        title: 'Berita Utama',
        slug: 'berita-utama',
        excerpt: 'Ringkasan berita utama.',
        published_date: '2026-04-12',
        image_url: '/images/news.jpg',
        ...overrides,
    };
}

function makeGalleryItem(
    overrides: Partial<PublicGalleryItem> = {},
): PublicGalleryItem {
    return {
        id: 1,
        title: 'Dokumentasi Kegiatan',
        description: 'Deskripsi dokumentasi kegiatan.',
        image_url: '/images/gallery.jpg',
        alt: 'Foto dokumentasi kegiatan',
        ...overrides,
    };
}

function makePagination(
    overrides: Partial<{
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
        links: Array<{ label: string; url: string | null; active: boolean }>;
    }> = {},
) {
    const currentPage = overrides.current_page ?? 1;
    const lastPage = overrides.last_page ?? 1;
    const total = overrides.total ?? 0;

    return {
        current_page: currentPage,
        last_page: lastPage,
        per_page: overrides.per_page ?? 12,
        total,
        from: overrides.from ?? (total > 0 ? 1 : null),
        to: overrides.to ?? (total > 0 ? total : null),
        links:
            overrides.links ??
            (lastPage > 1
                ? [
                      {
                          label: 'Sebelumnya',
                          url: currentPage > 1 ? '?page=1' : null,
                          active: false,
                      },
                      {
                          label: '1',
                          url: '/public?page=1',
                          active: currentPage === 1,
                      },
                      {
                          label: '2',
                          url: '/public?page=2',
                          active: currentPage === 2,
                      },
                      {
                          label: 'Berikutnya',
                          url: currentPage < lastPage ? '?page=2' : null,
                          active: false,
                      },
                  ]
                : []),
    };
}

function renderHome(empty = false): string {
    const props = empty
        ? {
              media: {
                  hero: {
                      title: null,
                      image_url: '/images/image-placeholder.svg',
                      is_placeholder: true,
                  },
                  banner: {
                      title: null,
                      image_url: '/images/image-placeholder.svg',
                      is_placeholder: true,
                  },
              },
              statistics: { members: 0, divisions: 0 },
              pillars: [],
              divisions: [],
              featuredMembers: [],
              latestNews: [],
              latestGallery: [],
          }
        : {
              media: {
                  hero: {
                      title: 'Hero',
                      image_url: '/images/hero.jpg',
                      is_placeholder: false,
                  },
                  banner: {
                      title: 'Banner',
                      image_url: '/images/banner.jpg',
                      is_placeholder: false,
                  },
              },
              statistics: { members: 1, divisions: 1 },
              pillars: [
                  {
                      id: 1,
                      title: 'Pilar Organisasi',
                      description: 'Deskripsi pilar.',
                      avatar_url: '/images/pillar.jpg',
                  },
              ],
              divisions: [
                  {
                      id: 1,
                      name: 'Divisi Humas',
                      sort_order: 1,
                      members_count: 1,
                  },
              ],
              featuredMembers: [
                  {
                      id: 1,
                      name: 'Santri Rahasia',
                      gender: 'male',
                      gender_label: 'Ikhwan',
                      photo_url: '/images/member.jpg',
                      division_name: 'Divisi Humas',
                  },
              ],
              latestNews: [
                  {
                      ...makeNewsCard(),
                      published_date_label: '12 April 2026',
                  },
              ],
              latestGallery: [
                  {
                      id: 1,
                      title: 'Dokumentasi Kegiatan',
                      description: 'Deskripsi dokumentasi kegiatan.',
                      image_url: '/images/gallery.jpg',
                  },
              ],
          };

    return renderPublicPage(<Home {...props} />, { url: '/' });
}

describe('Public semantic HTML, headings, breadcrumbs, and internal links', () => {
    it('home keeps one main, one h1, logical headings, and contextual public links', () => {
        const html = renderHome();

        expectPublicPageStructure(html);
        expect(html).toContain('aria-labelledby="home-hero-heading"');
        expect(html).toContain('aria-labelledby="ringkasan-divisi-heading"');
        expect(html).toContain('aria-labelledby="berita-terbaru-heading"');
        expect(html).toContain('aria-labelledby="galeri-terbaru-heading"');
        expect(extractHrefs(html)).toEqual(
            expect.arrayContaining([
                '/divisi',
                '/anggota',
                '/berita',
                '/berita/berita-utama',
                '/galeri',
            ]),
        );

        const emptyHtml = renderHome(true);

        expectPublicPageStructure(emptyHtml);
        expect(emptyHtml).toContain('Pilar organisasi belum ditambahkan.');
        expect(emptyHtml).toContain('Belum ada berita yang dipublikasikan.');
        expect(emptyHtml).toContain('Belum ada dokumentasi galeri.');
    });

    it('home latest-news card keeps min-w-0 on metadata wrapper alongside Baca Artikel CTA', () => {
        const html = renderHome();
        const cardMatch = html.match(
            /<a[^>]*href="\/berita\/berita-utama"[^>]*>[\s\S]*?<\/a>/,
        );

        expect(cardMatch).not.toBeNull();

        const cardHtml = cardMatch![0];

        expect(cardHtml).toContain('Baca Artikel');
        expect(cardHtml).toContain('Publikasi Resmi Organisasi');
        expect(cardHtml).toMatch(
            /class="[^"]*flex[^"]*min-w-0[^"]*items-center[^"]*"[^>]*>[\s\S]*?Publikasi Resmi Organisasi[\s\S]*?<span[^>]*class="[^"]*shrink-0[^"]*"[^>]*>Baca Artikel<\/span>/,
        );
    });

    it('divisions keeps logical headings, section landmarks, and a safe member directory link', () => {
        const member = makeMember();
        const html = renderPublicPage(
            <Divisions
                divisions={[
                    {
                        id: 1,
                        name: 'Divisi Humas',
                        sort_order: 1,
                        members: [member],
                    },
                ]}
                pagination={makePagination({ total: 1 })}
            />,
            { url: '/divisi' },
        );

        expectPublicPageStructure(html);
        expect(countOpeningTag(html, 'section')).toBeGreaterThanOrEqual(1);
        expect(html).toContain('aria-labelledby="divisi-1-heading"');
        expect(html).toContain('id="divisi-1-heading"');
        expect(headingLevels(html)).toEqual([1, 2, 3]);
        expect(extractHrefs(html)).toContain('/anggota');

        const hrefs = extractHrefs(html);
        expect(
            hrefs.some((href) =>
                href.includes(encodeURIComponent(member.name)),
            ),
        ).toBe(false);
        expect(
            hrefs.some(
                (href) =>
                    href.includes('vision_mission') || href.includes('Misi'),
            ),
        ).toBe(false);

        const emptyHtml = renderPublicPage(
            <Divisions
                divisions={[]}
                pagination={makePagination({ total: 0 })}
            />,
            { url: '/divisi' },
        );

        expectPublicPageStructure(emptyHtml);
        expect(emptyHtml).toContain('Belum ada data divisi yang ditambahkan.');
    });

    it('members promotes card headings to h2 under the page h1 and keeps filtered/empty states valid', () => {
        const member = makeMember();
        const html = renderPublicPage(
            <Members
                members={[member]}
                divisions={[{ id: 1, name: 'Divisi Humas' }]}
                filters={{ division_id: null, gender: null, q: null }}
                pagination={makePagination({ total: 1 })}
                total_members={1}
            />,
            { url: '/anggota' },
        );

        expectPublicPageStructure(html);
        expect(headingLevels(html)).toEqual([1, 2]);
        expect(html).not.toContain('<h3');

        const hrefs = extractHrefs(html);
        expect(
            hrefs.some((href) =>
                href.includes(encodeURIComponent(member.name)),
            ),
        ).toBe(false);
        expect(
            hrefs.some((href) => href.includes('Misi pribadi rahasia')),
        ).toBe(false);

        const filteredEmptyHtml = renderPublicPage(
            <Members
                members={[]}
                divisions={[{ id: 1, name: 'Divisi Humas' }]}
                filters={{ division_id: 1, gender: 'male', q: 'tidak ada' }}
                pagination={makePagination({ total: 0 })}
                total_members={1}
            />,
            { url: '/anggota?division_id=1&gender=male&q=tidak+ada' },
        );

        expectPublicPageStructure(filteredEmptyHtml);
        expect(filteredEmptyHtml).toContain(
            'Tidak ada anggota yang sesuai filter',
        );

        const emptyHtml = renderPublicPage(
            <Members
                members={[]}
                divisions={[{ id: 1, name: 'Divisi Humas' }]}
                filters={{ division_id: null, gender: null, q: null }}
                pagination={makePagination({ total: 0 })}
                total_members={0}
            />,
            { url: '/anggota' },
        );

        expectPublicPageStructure(emptyHtml);
        expect(emptyHtml).toContain('Belum ada anggota yang terdaftar');
    });

    it('news index keeps article cards as h2 articles and handles empty and paginated states', () => {
        const html = renderPublicPage(
            <NewsIndex
                articles={[
                    makeNewsCard(),
                    makeNewsCard({
                        id: 2,
                        slug: 'berita-kedua',
                        title: 'Berita Kedua',
                    }),
                ]}
                pagination={makePagination({ last_page: 2, total: 6 })}
            />,
            { url: '/berita' },
        );

        expectPublicPageStructure(html);
        expect(headingLevels(html)).toEqual([1, 2, 2]);
        expect(countOpeningTag(html, 'article')).toBe(2);
        expect(extractHrefs(html)).toEqual(
            expect.arrayContaining([
                '/berita/berita-utama',
                '/berita/berita-kedua',
            ]),
        );
        expect(html).toContain('aria-label="Navigasi halaman berita"');

        const emptyHtml = renderPublicPage(
            <NewsIndex
                articles={[]}
                pagination={makePagination({ total: 0 })}
            />,
            { url: '/berita' },
        );

        expectPublicPageStructure(emptyHtml);
        expect(emptyHtml).toContain('Belum ada berita yang dipublikasikan');
    });

    it('news detail renders article, complementary related aside, breadcrumbs, and contextual links', () => {
        const article: PublicNewsDetail = {
            id: 1,
            title: 'Pelantikan Pengurus OSIS 2026',
            slug: 'pelantikan-pengurus-osis-2026',
            content: 'Isi berita lengkap.',
            published_date: '2026-04-12',
            image_url: '/images/news.jpg',
        };
        const related = makeNewsCard({
            id: 2,
            title: 'Artikel Terkait',
            slug: 'artikel-terkait',
        });
        const breadcrumbs = [
            {
                label: 'Beranda',
                href: '/',
                url: 'https://osis.smpbq.sch.id/',
            },
            {
                label: 'Berita',
                href: '/berita',
                url: 'https://osis.smpbq.sch.id/berita',
            },
            {
                label: article.title,
                href: '/berita/pelantikan-pengurus-osis-2026',
                url: 'https://osis.smpbq.sch.id/berita/pelantikan-pengurus-osis-2026',
            },
        ];
        const html = renderPublicPage(
            <NewsShow article={article} relatedArticles={[related]} />,
            {
                url: '/berita/pelantikan-pengurus-osis-2026',
                props: { seo: makeSeo({ breadcrumbs }) },
            },
        );

        expectPublicPageStructure(html);
        expect(headingLevels(html)).toEqual([1, 2, 3]);
        expect(html).toMatch(/<article(?=[\s>])[\s\S]*?<h1(?=[\s>])/);
        expect(html).toMatch(
            /<aside[^>]*aria-labelledby="related-articles-heading"[\s\S]*?<article(?=[\s>])/,
        );
        expect(html).toContain('id="related-articles-heading"');
        expect(extractHrefs(html)).toEqual(
            expect.arrayContaining(['/', '/berita', '/berita/artikel-terkait']),
        );

        const breadcrumbMatch = html.match(
            /<nav aria-label="Breadcrumb"[\s\S]*?<\/nav>/,
        );
        expect(breadcrumbMatch).not.toBeNull();

        const breadcrumbHtml = breadcrumbMatch?.[0] ?? '';
        expect(breadcrumbHtml).toContain('<ol');
        expect(breadcrumbHtml.match(/<li(?=[\s>])/g) ?? []).toHaveLength(3);
        expect(breadcrumbHtml).toMatch(/<a[^>]*href="\/"[^>]*>Beranda<\/a>/);
        expect(breadcrumbHtml).toMatch(
            /<a[^>]*href="\/berita"[^>]*>Berita<\/a>/,
        );
        expect(breadcrumbHtml).toMatch(
            /<span[^>]*aria-current="page"[^>]*>Pelantikan Pengurus OSIS 2026<\/span>/,
        );

        const withoutRelated = renderPublicPage(
            <NewsShow article={article} relatedArticles={[]} />,
            {
                url: '/berita/pelantikan-pengurus-osis-2026',
                props: { seo: makeSeo({ breadcrumbs }) },
            },
        );

        expectPublicPageStructure(withoutRelated);
        expect(withoutRelated).not.toContain('Artikel Lainnya');
        expect(withoutRelated).not.toContain('<aside');
    });

    it('breadcrumbs wrap long article titles on narrow viewports without overflow-prone classes', () => {
        const longTitle =
            'Pelantikan Pengurus OSIS SMP Baitul Quran Yogyakarta Masa Bakti 2026 2027 dengan Program Kerja Lengkap dan Berkelanjutan';
        const article: PublicNewsDetail = {
            id: 1,
            title: longTitle,
            slug: 'pelantikan-pengurus-osis-2026-2027',
            content: 'Isi berita.',
            published_date: '2026-04-12',
            image_url: '/images/news.jpg',
        };
        const html = renderPublicPage(
            <NewsShow article={article} relatedArticles={[]} />,
            {
                url: `/berita/${article.slug}`,
                props: {
                    seo: makeSeo({
                        breadcrumbs: [
                            {
                                label: 'Beranda',
                                href: '/',
                                url: 'https://osis.smpbq.sch.id/',
                            },
                            {
                                label: 'Berita',
                                href: '/berita',
                                url: 'https://osis.smpbq.sch.id/berita',
                            },
                            {
                                label: longTitle,
                                href: `/berita/${article.slug}`,
                                url: `https://osis.smpbq.sch.id/berita/${article.slug}`,
                            },
                        ],
                    }),
                },
            },
        );

        const breadcrumbHtml =
            html.match(/<nav aria-label="Breadcrumb"[\s\S]*?<\/nav>/)?.[0] ??
            '';

        expect(breadcrumbHtml).toContain(longTitle);
        expect(breadcrumbHtml).toContain('flex-wrap');
        expect(breadcrumbHtml).toContain('break-words');
        expect(breadcrumbHtml).not.toContain('whitespace-nowrap');
        expect(breadcrumbHtml).not.toContain('truncate');
    });

    it('gallery keeps article cards and links to related public news', () => {
        const html = renderPublicPage(
            <GalleryIndex
                items={[makeGalleryItem()]}
                pagination={makePagination({ total: 1 })}
            />,
            { url: '/galeri' },
        );

        expectPublicPageStructure(html);
        expect(headingLevels(html)).toEqual([1, 2]);
        expect(countOpeningTag(html, 'article')).toBe(1);
        expect(extractHrefs(html)).toContain('/berita');
        expect(html).toContain('Baca berita kegiatan terbaru');

        const emptyHtml = renderPublicPage(
            <GalleryIndex
                items={[]}
                pagination={makePagination({ total: 0 })}
            />,
            { url: '/galeri' },
        );

        expectPublicPageStructure(emptyHtml);
        expect(emptyHtml).toContain('Belum ada foto dokumentasi di galeri');
        expect(extractHrefs(emptyHtml)).toContain('/berita');
    });

    it('fade-up can render above-the-fold content immediately', () => {
        const immediateHtml = renderToStaticMarkup(
            <FadeUp immediate>
                <img src="/images/hero.jpg" alt="Hero" />
            </FadeUp>,
        );
        const deferredHtml = renderToStaticMarkup(
            <FadeUp>
                <img src="/images/related.jpg" alt="Terkait" />
            </FadeUp>,
        );

        expect(immediateHtml).toContain('opacity-100');
        expect(immediateHtml).not.toContain('opacity-0');
        expect(deferredHtml).toContain('opacity-0');
    });

    it('public content images have meaningful alt text and prioritize above-the-fold images', () => {
        const imageTag = (html: string, src: string): string => {
            const match = html.match(
                new RegExp(`<img(?=[\\s>])[^>]*src="${src}"[^>]*>`),
            );

            expect(match).not.toBeNull();

            return match![0];
        };

        const expectMeaningfulAlts = (html: string): void => {
            const images = html.match(/<img(?=[\s>])[^>]*>/g) ?? [];

            expect(images.length).toBeGreaterThan(0);

            for (const image of images) {
                expect(image).not.toMatch(/\balt=""/);
                expect(image).toMatch(/\balt="[^"]+"/);
                expect(image).toMatch(/\bwidth="[1-9]\d*"/);
                expect(image).toMatch(/\bheight="[1-9]\d*"/);
            }
        };

        const homeHtml = renderHome();
        expectMeaningfulAlts(homeHtml);
        expect(imageTag(homeHtml, '/images/hero.jpg')).toContain(
            'loading="eager"',
        );
        expect(imageTag(homeHtml, '/images/hero.jpg')).toMatch(
            /fetchpriority="high"/i,
        );
        expect(imageTag(homeHtml, '/images/banner.jpg')).toContain(
            'loading="lazy"',
        );
        expect(imageTag(homeHtml, '/images/banner.jpg')).not.toMatch(
            /fetchpriority=/i,
        );

        const article: PublicNewsDetail = {
            id: 1,
            title: 'Pelantikan Pengurus OSIS 2026',
            slug: 'pelantikan-pengurus-osis-2026',
            content: 'Isi berita lengkap.',
            published_date: '2026-04-12',
            image_url: '/images/news.jpg',
        };
        const newsIndexHtml = renderPublicPage(
            <NewsIndex
                articles={[
                    makeNewsCard(),
                    makeNewsCard({
                        id: 2,
                        slug: 'berita-kedua',
                        title: 'Berita Kedua',
                        image_url: '/images/news-2.jpg',
                    }),
                ]}
                pagination={makePagination({ total: 2 })}
            />,
            { url: '/berita' },
        );
        expectMeaningfulAlts(newsIndexHtml);
        expect(imageTag(newsIndexHtml, '/images/news.jpg')).toContain(
            'loading="eager"',
        );
        expect(imageTag(newsIndexHtml, '/images/news.jpg')).toMatch(
            /fetchpriority="high"/i,
        );
        expect(imageTag(newsIndexHtml, '/images/news-2.jpg')).toContain(
            'loading="lazy"',
        );
        expect(imageTag(newsIndexHtml, '/images/news-2.jpg')).not.toMatch(
            /fetchpriority=/i,
        );

        const newsDetailHtml = renderPublicPage(
            <NewsShow
                article={article}
                relatedArticles={[
                    makeNewsCard({ image_url: '/images/related.jpg' }),
                ]}
            />,
            { url: '/berita/pelantikan-pengurus-osis-2026' },
        );
        expectMeaningfulAlts(newsDetailHtml);
        expect(imageTag(newsDetailHtml, '/images/news.jpg')).toContain(
            'loading="eager"',
        );
        expect(imageTag(newsDetailHtml, '/images/news.jpg')).toMatch(
            /fetchpriority="high"/i,
        );
        expect(imageTag(newsDetailHtml, '/images/related.jpg')).toContain(
            'loading="lazy"',
        );

        const galleryHtml = renderPublicPage(
            <GalleryIndex
                items={[
                    makeGalleryItem(),
                    makeGalleryItem({
                        id: 2,
                        title: 'Dokumentasi Kedua',
                        image_url: '/images/gallery-2.jpg',
                    }),
                ]}
                pagination={makePagination({ total: 2 })}
            />,
            { url: '/galeri' },
        );
        expectMeaningfulAlts(galleryHtml);
        expect(imageTag(galleryHtml, '/images/gallery.jpg')).toContain(
            'loading="eager"',
        );
        expect(imageTag(galleryHtml, '/images/gallery.jpg')).toMatch(
            /fetchpriority="high"/i,
        );
        expect(imageTag(galleryHtml, '/images/gallery-2.jpg')).toContain(
            'loading="lazy"',
        );

        const memberHtml = renderPublicPage(
            <Members
                members={[
                    makeMember(),
                    makeMember({
                        id: 2,
                        name: 'Santri Kedua',
                        photo_url: '/images/member-2.jpg',
                    }),
                ]}
                divisions={[{ id: 1, name: 'Divisi Humas' }]}
                filters={{ division_id: null, gender: null, q: null }}
                pagination={makePagination({ total: 2 })}
                total_members={2}
            />,
            { url: '/anggota' },
        );
        expectMeaningfulAlts(memberHtml);
        expect(memberHtml).toContain('alt="Foto Santri Rahasia"');
        expect(imageTag(memberHtml, '/images/member.jpg')).toContain(
            'loading="eager"',
        );
        expect(imageTag(memberHtml, '/images/member.jpg')).toMatch(
            /fetchpriority="high"/i,
        );
        expect(imageTag(memberHtml, '/images/member-2.jpg')).toContain(
            'loading="lazy"',
        );
        expect(imageTag(memberHtml, '/images/member-2.jpg')).not.toMatch(
            /fetchpriority=/i,
        );

        const divisionsHtml = renderPublicPage(
            <Divisions
                divisions={[
                    {
                        id: 1,
                        name: 'Divisi Humas',
                        sort_order: 1,
                        members: [makeMember()],
                    },
                ]}
                pagination={makePagination({ total: 1 })}
            />,
            { url: '/divisi' },
        );
        expectMeaningfulAlts(divisionsHtml);
        expect(imageTag(divisionsHtml, '/images/member.jpg')).toContain(
            'loading="lazy"',
        );
        expect(imageTag(divisionsHtml, '/images/member.jpg')).not.toMatch(
            /fetchpriority=/i,
        );
    });
});
