/**
 * Public gallery item payload rendered on /galeri and in the lightbox.
 */
export type PublicGalleryItem = {
    id: number;
    title: string;
    description: string;
    image_url: string;
    alt: string;
};

export type GalleryPaginationLink = {
    label: string;
    url: string | null;
    active: boolean;
};

export type GalleryPagination = {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: GalleryPaginationLink[];
};
