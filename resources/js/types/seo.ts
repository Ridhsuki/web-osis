export type SeoOpenGraph = {
    title: string;
    description: string;
    type: 'website' | 'article';
    url: string;
    image: string;
    site_name: string;
    locale: string;
    published_time?: string;
};

export type SeoTwitterCard = {
    card: 'summary' | 'summary_large_image';
    title: string;
    description: string;
    image: string;
};

export type SeoBreadcrumbItem = {
    label: string;
    href: string;
    url: string;
};

export type SeoMetadata = {
    title: string;
    full_title: string;
    description: string | null;
    robots: string;
    canonical: string | null;
    og: SeoOpenGraph | null;
    twitter: SeoTwitterCard | null;
    breadcrumbs?: SeoBreadcrumbItem[];
    preload_image?: string | null;
};
