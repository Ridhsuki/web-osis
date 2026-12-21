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
            serverHead={() => [
                `<meta data-inertia="application-name" name="application-name" content="${appName}" />`,
            ]}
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
    });
});
