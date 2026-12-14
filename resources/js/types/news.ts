/**
 * Public news card payload shared by the Berita index and related articles.
 */
export type PublicNewsCard = {
    id: number;
    title: string;
    slug: string;
    excerpt: string;
    published_date: string;
    image_url: string;
};

/**
 * Full public news detail payload rendered on /berita/{slug}.
 */
export type PublicNewsDetail = {
    id: number;
    title: string;
    slug: string;
    content: string;
    published_date: string;
    image_url: string;
};

export type NewsPaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

export type NewsPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: NewsPaginationLink[];
};
