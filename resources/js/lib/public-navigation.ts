export type PublicNavigationItem = {
    label: string;
    href: string;
};

export type PublicFooterGroup = {
    title: string;
    items: PublicNavigationItem[];
};

/**
 * Canonical public paths approved in the public website backlog (issues
 * #25-#29). These pages are built in those issues; the layout exposes the
 * approved paths now so navigation does not need to change again later.
 */
export const publicNavigation: PublicNavigationItem[] = [
    { label: 'Beranda', href: '/' },
    { label: 'Divisi', href: '/divisi' },
    { label: 'Anggota', href: '/anggota' },
    { label: 'Berita', href: '/berita' },
    { label: 'Galeri', href: '/galeri' },
];

export const publicFooterNavigation: PublicFooterGroup[] = [
    {
        title: 'Navigasi Utama',
        items: [
            { label: 'Beranda Organisasi', href: '/' },
            { label: 'Struktur Divisi', href: '/divisi' },
            { label: 'Direktori Anggota', href: '/anggota' },
        ],
    },
    {
        title: 'Publikasi & Media',
        items: [
            { label: 'Berita & Artikel', href: '/berita' },
            { label: 'Galeri Dokumentasi', href: '/galeri' },
        ],
    },
];
