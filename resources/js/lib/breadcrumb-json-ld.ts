import type { SeoBreadcrumbItem } from '@/types';

/**
 * Serialize trusted breadcrumb items into a schema.org BreadcrumbList payload.
 * `<`, `>`, and `&` are escaped so the script content cannot break out of its
 * tag even when an article title contains markup-like characters.
 */
export function buildBreadcrumbJsonLd(
    breadcrumbs: SeoBreadcrumbItem[],
): string | null {
    if (breadcrumbs.length === 0) {
        return null;
    }

    return JSON.stringify({
        '@context': 'https://schema.org',
        '@type': 'BreadcrumbList',
        itemListElement: breadcrumbs.map((item, index) => ({
            '@type': 'ListItem',
            position: index + 1,
            name: item.label,
            item: item.url,
        })),
    })
        .replaceAll('<', '\\u003c')
        .replaceAll('>', '\\u003e')
        .replaceAll('&', '\\u0026')
        .replaceAll('\u2028', '\\u2028')
        .replaceAll('\u2029', '\\u2029');
}
