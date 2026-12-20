import {
    Camera,
    ImageIcon,
    Layers,
    LayoutDashboard,
    Newspaper,
    Plus,
    Sparkles,
    Upload,
    Users,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { dashboard } from '@/routes/admin';
import { index as divisionsIndex } from '@/routes/admin/divisions';
import { index as financeIndex } from '@/routes/admin/finance';
import { index as galleryIndex } from '@/routes/admin/gallery';
import { index as homepageMediaIndex } from '@/routes/admin/homepage-media';
import { index as membersIndex } from '@/routes/admin/members';
import { index as newsIndex } from '@/routes/admin/news';
import { index as pillarsIndex } from '@/routes/admin/pillars';

export type AdminNavigationItem = {
    label: string;
    description: string;
    icon: LucideIcon;
    /**
     * Registered admin path, or `null` while the module waits for its CRUD issue.
     * Upcoming items without a route are never rendered as links.
     */
    href: string | null;
};

/**
 * Canonical admin navigation matching the prototype labels and order.
 *
 * All eight admin modules resolve to their authenticated live pages.
 */
export const adminNavigation: AdminNavigationItem[] = [
    {
        label: 'Ringkasan Dashboard',
        description: 'Ringkasan dashboard dan aktivitas terbaru',
        icon: LayoutDashboard,
        href: dashboard.url(),
    },
    {
        label: 'Dana & Keuangan OSIS',
        description: 'Pemasukan, pengeluaran, dan saldo',
        icon: Wallet,
        href: financeIndex.url(),
    },
    {
        label: 'Foto Beranda',
        description: 'Foto hero dan banner beranda',
        icon: Camera,
        href: homepageMediaIndex.url(),
    },
    {
        label: 'Pilar Organisasi',
        description: 'Pilar organisasi dan urutannya',
        icon: Sparkles,
        href: pillarsIndex.url(),
    },
    {
        label: 'Pengelolaan Divisi',
        description: 'Struktur divisi organisasi',
        icon: Layers,
        href: divisionsIndex.url(),
    },
    {
        label: 'Pengelolaan Anggota',
        description: 'Direktori pengurus OSIS',
        icon: Users,
        href: membersIndex.url(),
    },
    {
        label: 'Pengelolaan Berita',
        description: 'Artikel dan publikasi kegiatan',
        icon: Newspaper,
        href: newsIndex.url(),
    },
    {
        label: 'Pengelolaan Galeri',
        description: 'Dokumentasi visual kegiatan',
        icon: ImageIcon,
        href: galleryIndex.url(),
    },
];

export type AdminQuickAction = {
    label: string;
    description: string;
    icon: LucideIcon;
    href: string;
};

/**
 * Quick actions from the prototype dashboard mapped to their stable
 * authenticated admin module routes.
 */
export const adminQuickActions: AdminQuickAction[] = [
    {
        label: 'Tambah Divisi Baru',
        description: 'Kelola struktur divisi organisasi',
        icon: Plus,
        href: divisionsIndex.url(),
    },
    {
        label: 'Tambah Anggota Baru',
        description: 'Tambahkan pengurus ke direktori',
        icon: Plus,
        href: membersIndex.url(),
    },
    {
        label: 'Publikasikan Berita',
        description: 'Tulis artikel kegiatan terbaru',
        icon: Plus,
        href: newsIndex.url(),
    },
    {
        label: 'Unggah Galeri',
        description: 'Tambahkan dokumentasi visual',
        icon: Upload,
        href: galleryIndex.url(),
    },
    {
        label: 'Ganti Foto Hero & Banner Beranda',
        description: 'Atur media utama halaman beranda',
        icon: Camera,
        href: homepageMediaIndex.url(),
    },
];

/**
 * Determine whether an admin navigation item is active for the current path.
 *
 * The dashboard is matched exactly so it never highlights for nested admin
 * routes. Other modules also stay active for their nested detail routes.
 */
export function isAdminNavigationItemActive(
    item: AdminNavigationItem,
    currentPath: string,
): boolean {
    if (item.href === null) {
        return false;
    }

    const normalizedPath = currentPath.replace(/\/+$/, '') || '/';
    const dashboardPath = dashboard.url();

    if (item.href === dashboardPath) {
        return normalizedPath === dashboardPath;
    }

    return (
        normalizedPath === item.href ||
        normalizedPath.startsWith(`${item.href}/`)
    );
}

/**
 * Find the navigation entry matching the current path for the topbar title.
 */
export function activeAdminNavigationItem(
    currentPath: string,
): AdminNavigationItem | null {
    return (
        adminNavigation.find((item) =>
            isAdminNavigationItemActive(item, currentPath),
        ) ?? null
    );
}
