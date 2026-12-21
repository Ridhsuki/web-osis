import { createHeadManager } from '@inertiajs/core';
import { App } from '@inertiajs/react';
import { renderToStaticMarkup } from 'react-dom/server';
import { describe, expect, it } from 'vitest';
import SeoHead from '@/components/seo-head';
import type { SeoMetadata } from '@/types';

const appName = 'OSIS SMP Baitul Quran Yogyakarta';

function renderHeadForSeo(
    seo: SeoMetadata,
    component = 'home',
    applyTitleCallback = true,
    serverHeadTags?: string[],
): string[] {
    let headTags: string[] = [];

    renderToStaticMarkup(
        <App
            initialPage={{
                component,
                props: {
                    errors: {},
                    name: appName,
                    auth: { user: null },
                    sidebarOpen: true,
                    seo,
                },
                url: '/',
                version: '1',
                clearHistory: false,
                encryptHistory: false,
                rescuedProps: [],
                flash: {},
                rememberedState: {},
            }}
            initialComponent={() => <SeoHead />}
            resolveComponent={() => () => <SeoHead />}
            titleCallback={(title) =>
                applyTitleCallback
                    ? title
                        ? `${title} - ${appName}`
                        : appName
                    : title
            }
            serverHead={() =>
                serverHeadTags ?? [
                    `<meta data-inertia="application-name" name="application-name" content="${appName}" />`,
                ]
            }
            onHeadUpdate={(elements) => {
                headTags = elements;
            }}
        />,
    );

    return headTags;
}

describe('SeoHead Inertia synchronization', () => {
    it('renders matching Inertia head tags without duplicate keys for public article pages', () => {
        const tags = renderHeadForSeo(
            {
                title: 'Pelantikan OSIS',
                full_title: `Pelantikan OSIS - ${appName}`,
                description: 'Ringkasan pelantikan pengurus OSIS.',
                robots: 'index, follow',
                canonical: 'https://osis.smpbq.sch.id/berita/pelantikan-osis',
                og: {
                    title: 'Pelantikan OSIS',
                    description: 'Ringkasan pelantikan pengurus OSIS.',
                    type: 'article',
                    url: 'https://osis.smpbq.sch.id/berita/pelantikan-osis',
                    image: 'https://osis.smpbq.sch.id/storage/osis/news/pelantikan.jpg',
                    site_name: appName,
                    locale: 'id_ID',
                    published_time: '2026-04-12',
                },
                twitter: {
                    card: 'summary_large_image',
                    title: 'Pelantikan OSIS',
                    description: 'Ringkasan pelantikan pengurus OSIS.',
                    image: 'https://osis.smpbq.sch.id/storage/osis/news/pelantikan.jpg',
                },
            },
            'news/show',
        );

        const joined = tags.join('\n');

        expect(joined).toContain(
            `<title data-inertia="">Pelantikan OSIS - ${appName}</title>`,
        );
        expect(joined).toContain('data-inertia="application-name"');
        expect(joined).toContain('data-inertia="description"');
        expect(joined).toContain('data-inertia="robots"');
        expect(joined).toContain('content="index, follow"');
        expect(joined).toContain('data-inertia="canonical"');
        expect(joined).toContain(
            'href="https://osis.smpbq.sch.id/berita/pelantikan-osis"',
        );
        expect(joined).toContain('data-inertia="og:type"');
        expect(joined).toContain('content="article"');
        expect(joined).toContain('data-inertia="article:published_time"');
        expect(joined).toContain('content="2026-04-12"');
        expect(joined).toContain('data-inertia="twitter:card"');

        expect(tags.filter((tag) => tag.startsWith('<title '))).toHaveLength(1);
        expect(
            tags.filter((tag) => tag.includes('data-inertia="canonical"')),
        ).toHaveLength(1);
        expect(
            tags.filter((tag) => tag.includes('data-inertia="og:title"')),
        ).toHaveLength(1);
    });

    it('renders one safely escaped breadcrumb list json-ld script matching the visible breadcrumb data', () => {
        const tags = renderHeadForSeo(
            {
                title: 'Rapat <Kerja> & Evaluasi',
                full_title: `Rapat <Kerja> & Evaluasi - ${appName}`,
                description: 'Ringkasan rapat kerja.',
                robots: 'index, follow',
                canonical: 'https://osis.smpbq.sch.id/berita/rapat-kerja',
                og: null,
                twitter: null,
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
                        label: 'Rapat <Kerja> & Evaluasi',
                        href: '/berita/rapat-kerja',
                        url: 'https://osis.smpbq.sch.id/berita/rapat-kerja',
                    },
                ],
            },
            'news/show',
        );

        const scripts = tags.filter((tag) =>
            tag.includes('data-inertia="breadcrumb-jsonld"'),
        );

        expect(scripts).toHaveLength(1);
        expect(scripts[0]).toContain('type="application/ld+json"');

        const content = scripts[0]
            .replace(/^<script[^>]*>/, '')
            .replace(/<\/script>$/, '');

        expect(content).toContain('\\u003cKerja\\u003e');
        expect(content).toContain('\\u0026');
        expect(content).not.toContain('</script>');

        const decoded = JSON.parse(content) as {
            '@context': string;
            '@type': string;
            itemListElement: Array<{
                '@type': string;
                position: number;
                name: string;
                item: string;
            }>;
        };

        expect(decoded).toEqual({
            '@context': 'https://schema.org',
            '@type': 'BreadcrumbList',
            itemListElement: [
                {
                    '@type': 'ListItem',
                    position: 1,
                    name: 'Beranda',
                    item: 'https://osis.smpbq.sch.id/',
                },
                {
                    '@type': 'ListItem',
                    position: 2,
                    name: 'Berita',
                    item: 'https://osis.smpbq.sch.id/berita',
                },
                {
                    '@type': 'ListItem',
                    position: 3,
                    name: 'Rapat <Kerja> & Evaluasi',
                    item: 'https://osis.smpbq.sch.id/berita/rapat-kerja',
                },
            ],
        });
    });

    it('deduplicates breadcrumb json-ld when the initial server head already renders it', () => {
        const serverBreadcrumbJsonLd =
            '<script data-inertia="breadcrumb-jsonld" type="application/ld+json">{"@context":"https://schema.org","@type":"BreadcrumbList","itemListElement":[]}</script>';
        const tags = renderHeadForSeo(
            {
                title: 'Pelantikan OSIS',
                full_title: `Pelantikan OSIS - ${appName}`,
                description: null,
                robots: 'index, follow',
                canonical: 'https://osis.smpbq.sch.id/berita/pelantikan-osis',
                og: null,
                twitter: null,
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
                        label: 'Pelantikan OSIS',
                        href: '/berita/pelantikan-osis',
                        url: 'https://osis.smpbq.sch.id/berita/pelantikan-osis',
                    },
                ],
            },
            'news/show',
            true,
            [
                `<meta data-inertia="application-name" name="application-name" content="${appName}" />`,
                serverBreadcrumbJsonLd,
            ],
        );

        const scripts = tags.filter((tag) =>
            tag.includes('data-inertia="breadcrumb-jsonld"'),
        );

        expect(scripts).toHaveLength(1);
        expect(scripts[0]).toContain(
            'https://osis.smpbq.sch.id/berita/pelantikan-osis',
        );
        expect(scripts[0]).not.toContain('"itemListElement":[]');
    });

    it('removes obsolete article and social tags when navigating from public detail to private routes', () => {
        let currentHead: string[] = [];

        const headManager = createHeadManager(
            true,
            (title) => (title ? `${title} - ${appName}` : appName),
            (elements) => {
                currentHead = elements;
            },
            [
                `<meta data-inertia="application-name" name="application-name" content="${appName}" />`,
            ],
        );

        const articleTags = renderHeadForSeo(
            {
                title: 'Pelantikan OSIS',
                full_title: `Pelantikan OSIS - ${appName}`,
                description: 'Ringkasan berita.',
                robots: 'index, follow',
                canonical: 'https://osis.smpbq.sch.id/berita/pelantikan-osis',
                og: {
                    title: 'Pelantikan OSIS',
                    description: 'Ringkasan berita.',
                    type: 'article',
                    url: 'https://osis.smpbq.sch.id/berita/pelantikan-osis',
                    image: 'https://osis.smpbq.sch.id/images/image-placeholder.svg',
                    site_name: appName,
                    locale: 'id_ID',
                    published_time: '2026-04-12',
                },
                twitter: {
                    card: 'summary_large_image',
                    title: 'Pelantikan OSIS',
                    description: 'Ringkasan berita.',
                    image: 'https://osis.smpbq.sch.id/images/image-placeholder.svg',
                },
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
                        label: 'Pelantikan OSIS',
                        href: '/berita/pelantikan-osis',
                        url: 'https://osis.smpbq.sch.id/berita/pelantikan-osis',
                    },
                ],
            },
            'news/show',
            false,
        ).filter((tag) => !tag.includes('data-inertia="application-name"'));

        const articleProvider = headManager.createProvider();
        articleProvider.update(articleTags);

        expect(
            currentHead.some((tag) =>
                tag.includes('data-inertia="article:published_time"'),
            ),
        ).toBe(true);
        expect(
            currentHead.some((tag) =>
                tag.includes('data-inertia="breadcrumb-jsonld"'),
            ),
        ).toBe(true);
        expect(
            currentHead.some((tag) => tag.includes('data-inertia="canonical"')),
        ).toBe(true);

        // Simulate SPA navigation: old page provider disconnects, private page connects
        articleProvider.disconnect();

        const loginTags = renderHeadForSeo(
            {
                title: 'Masuk Admin',
                full_title: `Masuk Admin - ${appName}`,
                description: null,
                robots: 'noindex, nofollow',
                canonical: null,
                og: null,
                twitter: null,
            },
            'auth/login',
            false,
        ).filter((tag) => !tag.includes('data-inertia="application-name"'));

        const loginProvider = headManager.createProvider();
        loginProvider.update(loginTags);

        const joined = currentHead.join('\n');

        expect(joined).toContain(
            `<title data-inertia="">Masuk Admin - ${appName}</title>`,
        );
        expect(joined).toContain('data-inertia="robots"');
        expect(joined).toContain('content="noindex, nofollow"');
        expect(joined).not.toContain('data-inertia="canonical"');
        expect(joined).not.toContain('data-inertia="description"');
        expect(joined).not.toContain('data-inertia="og:');
        expect(joined).not.toContain('data-inertia="article:published_time"');
        expect(joined).not.toContain('data-inertia="twitter:');
        expect(joined).not.toContain('data-inertia="breadcrumb-jsonld"');
    });
});
