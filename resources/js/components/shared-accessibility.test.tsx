import type { ReactNode } from 'react';
import { renderToStaticMarkup } from 'react-dom/server';
import { afterEach, describe, expect, it, vi } from 'vitest';
import GalleryLightbox from '@/components/gallery-lightbox';
import MemberDetailModal from '@/components/member-detail-modal';
import PublicFooter from '@/components/public-footer';
import PublicSearchResults from '@/components/public-search-results';
import TwoFactorRecoveryCodes from '@/components/two-factor-recovery-codes';

vi.mock('@inertiajs/react', () => ({
    Link: ({
        href,
        children,
        className,
        ...rest
    }: {
        href: string;
        children: ReactNode;
        className?: string;
        [key: string]: unknown;
    }) => (
        <a href={href} className={className} {...rest}>
            {children}
        </a>
    ),
    Form: ({ children }: { children: (state: unknown) => ReactNode }) => (
        <form>
            {typeof children === 'function'
                ? children({ processing: false })
                : children}
        </form>
    ),
    usePage: () => ({
        props: {
            name: 'OSIS SMP Baitul Quran Yogyakarta',
        },
    }),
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
        showCloseButton,
    }: {
        children: ReactNode;
        showCloseButton?: boolean;
        [key: string]: unknown;
    }) => (
        <div role="dialog" data-show-close={String(showCloseButton ?? true)}>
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
    vi.restoreAllMocks();
});

describe('Public and auth accessibility contracts', () => {
    it('renders PublicSearchResults with labelled lists and 44px minimum link targets across all sections', () => {
        const html = renderToStaticMarkup(
            <PublicSearchResults
                query="osis"
                onSelectResult={() => {}}
                results={{
                    hasResults: true,
                    totalMatched: 3,
                    displayedCount: 3,
                    divisions: [
                        { id: 1, name: 'Divisi Humas', url: '/divisi#1' },
                    ],
                    members: [
                        {
                            id: 2,
                            name: 'Ahmad Fauzi',
                            gender_label: 'Ikhwan',
                            photo_url: '/images/a.jpg',
                            url: '/anggota?q=Ahmad',
                            search_text: 'ahmad fauzi',
                        },
                    ],
                    news: [
                        {
                            id: 3,
                            title: 'Pelantikan Pengurus Baru',
                            slug: 'pelantikan',
                            url: '/berita/pelantikan',
                            search_text: 'pelantikan pengurus baru',
                        },
                    ],
                }}
            />,
        );

        expect(html).toContain('aria-labelledby=');
        expect(html).toContain('Divisi Humas');
        expect(html).toContain('Ahmad Fauzi');
        expect(html).toContain('Pelantikan Pengurus Baru');
        expect(html.match(/min-h-11/g)?.length).toBe(3);
    });

    it('renders GalleryLightbox with semantic dialog heading, description, and Indonesian button labels', () => {
        const html = renderToStaticMarkup(
            <GalleryLightbox
                selectedIndex={0}
                onClose={() => {}}
                onSelectIndex={() => {}}
                items={[
                    {
                        id: 1,
                        title: 'Rapat Kerja OSIS',
                        description: 'Pembahasan program kerja tahunan.',
                        image_url: '/images/galeri-1.jpg',
                        alt: 'Foto rapat kerja OSIS',
                    },
                    {
                        id: 2,
                        title: 'Bakti Sosial',
                        description: '',
                        image_url: '/images/galeri-2.jpg',
                        alt: 'Foto bakti sosial',
                    },
                ]}
            />,
        );

        expect(html).toContain('role="dialog"');
        expect(html).toContain('aria-label="Tutup pratinjau foto"');
        expect(html).toContain('aria-label="Foto sebelumnya"');
        expect(html).toContain('aria-label="Foto berikutnya"');
        expect(html).toContain('Foto 1 dari 2');
        expect(html).toContain('Rapat Kerja OSIS');
        expect(html).toContain('Pembahasan program kerja tahunan.');
    });

    it('renders MemberDetailModal with accessible title, description, and 44px close button', () => {
        const html = renderToStaticMarkup(
            <MemberDetailModal
                onClose={() => {}}
                member={{
                    id: 1,
                    name: 'Siti Aisyah',
                    gender: 'female',
                    gender_label: 'Akhwat',
                    division_id: 1,
                    division_name: 'Divisi Pendidikan',
                    photo_url: '/images/siti.jpg',
                    vision_mission: 'Meningkatkan budaya literasi.',
                    registered_at_label: '10 Januari 2026',
                }}
            />,
        );

        expect(html).toContain('role="dialog"');
        expect(html).toContain('Siti Aisyah');
        expect(html).toContain('Divisi Pendidikan');
        expect(html).toContain('Meningkatkan budaya literasi.');
        expect(html).toContain('min-h-11');
        expect(html).toContain('Tutup Profil');
    });

    it('renders TwoFactorRecoveryCodes with accessible toggle disclosure and list semantics', () => {
        const html = renderToStaticMarkup(
            <TwoFactorRecoveryCodes
                recoveryCodesList={['code-1', 'code-2']}
                fetchRecoveryCodes={async () => {}}
                errors={[]}
            />,
        );

        expect(html).toContain('aria-expanded="false"');
        expect(html).toContain('aria-controls="recovery-codes-section"');
        expect(html).toContain('role="list"');
        expect(html).toContain('aria-label="Kode pemulihan"');
        expect(html).toContain('Lihat kode pemulihan');
    });

    it('renders PublicFooter with accessible navigation links and high-contrast copyright text', () => {
        const html = renderToStaticMarkup(<PublicFooter />);

        expect(html).toContain('<footer');
        expect(html).toContain('min-h-11');
        expect(html).toContain('text-slate-400');
        expect(html).not.toContain('text-slate-500');
    });
});
