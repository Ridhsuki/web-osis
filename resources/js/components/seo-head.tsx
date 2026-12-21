import { Head, usePage } from '@inertiajs/react';
import { buildBreadcrumbJsonLd } from '@/lib/breadcrumb-json-ld';

type SeoHeadProps = {
    title?: string;
};

/**
 * Synchronizes document head metadata on initial hydration and Inertia SPA navigations
 * using stable `head-key` values that pair with Blade `<x-inertia::head>` `data-inertia` keys.
 */
export default function SeoHead({ title }: SeoHeadProps) {
    const { seo } = usePage().props;
    const resolvedTitle = seo?.title ?? title ?? '';
    const breadcrumbJsonLd = buildBreadcrumbJsonLd(seo?.breadcrumbs ?? []);

    return (
        <Head title={resolvedTitle}>
            {seo?.description ? (
                <meta
                    head-key="description"
                    name="description"
                    content={seo.description}
                />
            ) : null}
            {seo?.robots ? (
                <meta head-key="robots" name="robots" content={seo.robots} />
            ) : null}
            {seo?.canonical ? (
                <link
                    head-key="canonical"
                    rel="canonical"
                    href={seo.canonical}
                />
            ) : null}
            {seo?.og ? (
                <meta
                    head-key="og:title"
                    property="og:title"
                    content={seo.og.title}
                />
            ) : null}
            {seo?.og ? (
                <meta
                    head-key="og:description"
                    property="og:description"
                    content={seo.og.description}
                />
            ) : null}
            {seo?.og ? (
                <meta
                    head-key="og:type"
                    property="og:type"
                    content={seo.og.type}
                />
            ) : null}
            {seo?.og ? (
                <meta
                    head-key="og:url"
                    property="og:url"
                    content={seo.og.url}
                />
            ) : null}
            {seo?.og ? (
                <meta
                    head-key="og:image"
                    property="og:image"
                    content={seo.og.image}
                />
            ) : null}
            {seo?.og ? (
                <meta
                    head-key="og:site_name"
                    property="og:site_name"
                    content={seo.og.site_name}
                />
            ) : null}
            {seo?.og ? (
                <meta
                    head-key="og:locale"
                    property="og:locale"
                    content={seo.og.locale}
                />
            ) : null}
            {seo?.og?.published_time ? (
                <meta
                    head-key="article:published_time"
                    property="article:published_time"
                    content={seo.og.published_time}
                />
            ) : null}
            {seo?.twitter ? (
                <meta
                    head-key="twitter:card"
                    name="twitter:card"
                    content={seo.twitter.card}
                />
            ) : null}
            {seo?.twitter ? (
                <meta
                    head-key="twitter:title"
                    name="twitter:title"
                    content={seo.twitter.title}
                />
            ) : null}
            {seo?.twitter ? (
                <meta
                    head-key="twitter:description"
                    name="twitter:description"
                    content={seo.twitter.description}
                />
            ) : null}
            {seo?.twitter ? (
                <meta
                    head-key="twitter:image"
                    name="twitter:image"
                    content={seo.twitter.image}
                />
            ) : null}
            {breadcrumbJsonLd ? (
                <script head-key="breadcrumb-jsonld" type="application/ld+json">
                    {breadcrumbJsonLd}
                </script>
            ) : null}
        </Head>
    );
}
