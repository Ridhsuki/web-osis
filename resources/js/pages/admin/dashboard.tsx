import { Link, usePage } from '@inertiajs/react';
import {
    ArrowRight,
    ArrowUpRight,
    ImageIcon,
    Layers,
    Newspaper,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import SeoHead from '@/components/seo-head';
import SmartImage from '@/components/smart-image';
import { adminQuickActions } from '@/lib/admin-navigation';
import { cn } from '@/lib/utils';
import { index as divisionsIndex } from '@/routes/admin/divisions';
import { index as galleryIndex } from '@/routes/admin/gallery';
import { index as membersIndex } from '@/routes/admin/members';
import { index as newsIndex } from '@/routes/admin/news';

type DashboardStatistics = {
    divisions: number;
    members: {
        total: number;
        ikhwan: number;
        akhwat: number;
    };
    news: number;
    gallery: number;
};

type LatestNewsItem = {
    id: number;
    title: string;
    slug: string;
    published_date: string;
    published_date_label: string;
    image_url: string;
    url: string;
};

type LatestMemberItem = {
    id: number;
    name: string;
    gender_label: string;
    division_name: string;
    photo_url: string;
};

type LatestGalleryItem = {
    id: number;
    title: string;
    image_url: string;
};

type AdminDashboardProps = {
    statistics: DashboardStatistics;
    latestNews: LatestNewsItem[];
    latestMembers: LatestMemberItem[];
    latestGallery: LatestGalleryItem[];
};

type StatisticCard = {
    label: string;
    value: number;
    description: string;
    icon: LucideIcon;
    href: string;
    testId: string;
};

function StatisticSummaryCard({
    label,
    value,
    description,
    icon: Icon,
    href,
    testId,
}: StatisticCard) {
    return (
        <Link
            href={href}
            prefetch
            data-test={testId}
            className="group block rounded-3xl border border-slate-200/70 bg-white p-6 transition-all outline-none hover:border-brand/40 hover:shadow-md focus-visible:ring-3 focus-visible:ring-brand/40 motion-reduce:transition-none"
        >
            <div className="mb-4 flex items-center justify-between">
                <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                    <Icon className="size-5" aria-hidden="true" />
                </div>
                <ArrowUpRight
                    className="size-4 text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-brand motion-reduce:transform-none"
                    aria-hidden="true"
                />
            </div>
            <p className="font-display text-3xl font-extrabold text-slate-900">
                {value}
            </p>
            <p className="mt-1 text-xs font-bold text-slate-800">{label}</p>
            <p className="mt-0.5 text-[11px] text-slate-500">{description}</p>
        </Link>
    );
}

function EmptySection({ message }: { message: string }) {
    return (
        <p className="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-6 text-center text-xs text-slate-500">
            {message}
        </p>
    );
}

export default function AdminDashboard({
    statistics,
    latestNews,
    latestMembers,
    latestGallery,
}: AdminDashboardProps) {
    const { auth } = usePage().props;

    const statisticCards: StatisticCard[] = [
        {
            label: 'Jumlah Seluruh Divisi',
            value: statistics.divisions,
            description: 'Terurut berdasarkan kolom urutan',
            icon: Layers,
            href: divisionsIndex.url(),
            testId: 'dashboard-stat-divisions',
        },
        {
            label: 'Jumlah Seluruh Anggota',
            value: statistics.members.total,
            description: `${statistics.members.ikhwan} Ikhwan • ${statistics.members.akhwat} Akhwat`,
            icon: Users,
            href: membersIndex.url(),
            testId: 'dashboard-stat-members',
        },
        {
            label: 'Jumlah Seluruh Berita',
            value: statistics.news,
            description: 'Artikel & publikasi kegiatan',
            icon: Newspaper,
            href: newsIndex.url(),
            testId: 'dashboard-stat-news',
        },
        {
            label: 'Jumlah Seluruh Foto Galeri',
            value: statistics.gallery,
            description: 'Dokumentasi visual kegiatan',
            icon: ImageIcon,
            href: galleryIndex.url(),
            testId: 'dashboard-stat-gallery',
        },
    ];

    return (
        <>
            <SeoHead title="Dashboard Admin" />

            <div className="flex flex-col gap-8">
                <header>
                    <p className="text-xs font-semibold text-brand">
                        Panel Administrator
                        {auth.user !== null && (
                            <> &bull; Masuk sebagai @{auth.user.username}</>
                        )}
                    </p>
                    <h1 className="mt-1 font-display text-xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                        Ringkasan Dashboard
                    </h1>
                    <p className="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
                        {auth.user !== null
                            ? `Selamat datang, ${auth.user.name}. `
                            : ''}
                        Ringkasan data organisasi dan konten terbaru dari basis
                        data aplikasi.
                    </p>
                </header>

                <section aria-labelledby="admin-statistics-heading">
                    <h2 id="admin-statistics-heading" className="sr-only">
                        Statistik organisasi
                    </h2>
                    <div className="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
                        {statisticCards.map((card) => (
                            <StatisticSummaryCard key={card.label} {...card} />
                        ))}
                    </div>
                </section>

                <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <section
                        aria-labelledby="admin-quick-actions-heading"
                        className="rounded-3xl border border-slate-200/70 bg-white p-6 lg:col-span-7"
                    >
                        <h2
                            id="admin-quick-actions-heading"
                            className="mb-4 font-display text-base font-bold text-slate-900"
                        >
                            Aksi Cepat Pengelolaan Konten
                        </h2>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            {adminQuickActions.map((action) => {
                                const isHeroAction =
                                    action.label ===
                                    'Ganti Foto Hero & Banner Beranda';

                                return (
                                    <Link
                                        key={action.label}
                                        href={action.href}
                                        prefetch
                                        className={cn(
                                            'group flex items-center justify-between gap-3 rounded-2xl border p-3.5 text-left text-xs font-semibold transition outline-none focus-visible:ring-3 focus-visible:ring-brand/40',
                                            isHeroAction
                                                ? 'border-blue-200/70 bg-brand-soft text-brand hover:bg-blue-100/70 sm:order-last sm:col-span-2'
                                                : 'border-slate-200 text-slate-800 hover:border-brand hover:text-brand',
                                        )}
                                    >
                                        <span className="flex min-w-0 items-center gap-2.5">
                                            <action.icon
                                                className="size-4 shrink-0 text-brand"
                                                aria-hidden="true"
                                            />
                                            <span className="min-w-0">
                                                <span className="block truncate">
                                                    {action.label}
                                                </span>
                                                <span
                                                    className={cn(
                                                        'block truncate text-[11px] font-normal',
                                                        isHeroAction
                                                            ? 'text-brand/80'
                                                            : 'text-slate-500',
                                                    )}
                                                >
                                                    {action.description}
                                                </span>
                                            </span>
                                        </span>
                                        <ArrowRight
                                            className={cn(
                                                'size-4 shrink-0 transition-transform group-hover:translate-x-0.5 motion-reduce:transform-none',
                                                isHeroAction
                                                    ? 'text-brand'
                                                    : 'text-slate-400 group-hover:text-brand',
                                            )}
                                            aria-hidden="true"
                                        />
                                    </Link>
                                );
                            })}
                        </div>
                    </section>

                    <section
                        aria-labelledby="admin-modules-heading"
                        className="flex flex-col justify-between rounded-3xl bg-ink p-6 text-white lg:col-span-5"
                    >
                        <div>
                            <span className="mb-3 inline-block rounded-full bg-blue-500/20 px-3 py-1 text-[10px] font-semibold tracking-wider text-blue-300 uppercase">
                                Modul Admin
                            </span>
                            <h2
                                id="admin-modules-heading"
                                className="font-display text-lg font-bold"
                            >
                                Panel Dibangun Bertahap
                            </h2>
                            <p className="mt-2 text-xs leading-relaxed text-slate-300">
                                Dashboard, navigasi modul utama, Beranda Media,
                                Pilar, Divisi, Anggota, Berita, dan Galeri aktif
                                sekarang. Modul Dana OSIS menyusul pada tahap
                                berikutnya.
                            </p>
                        </div>
                        <p className="mt-5 rounded-2xl bg-white/5 px-4 py-3 text-[11px] text-slate-300">
                            Seluruh tautan mengarah ke rute admin terautentikasi
                            yang terdaftar.
                        </p>
                    </section>
                </div>

                <section
                    aria-labelledby="admin-latest-content-heading"
                    className="flex flex-col gap-6"
                >
                    <div>
                        <h2
                            id="admin-latest-content-heading"
                            className="font-display text-lg font-bold text-slate-900"
                        >
                            Konten Terbaru
                        </h2>
                        <p className="mt-1 text-xs text-slate-500">
                            Lima data terbaru dari setiap koleksi.
                        </p>
                    </div>

                    <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <div className="rounded-3xl border border-slate-200/70 bg-white p-6">
                            <div className="mb-4 flex items-center justify-between gap-3">
                                <h3 className="font-display text-sm font-bold text-slate-900">
                                    Berita Terbaru
                                </h3>
                                <Newspaper
                                    className="size-4 text-slate-400"
                                    aria-hidden="true"
                                />
                            </div>
                            {latestNews.length === 0 ? (
                                <EmptySection message="Belum ada berita yang tersimpan." />
                            ) : (
                                <ul className="space-y-3">
                                    {latestNews.map((article) => (
                                        <li key={article.id}>
                                            <Link
                                                href={article.url}
                                                className="group flex items-center gap-3 rounded-2xl p-2 transition-colors outline-none hover:bg-surface focus-visible:ring-3 focus-visible:ring-brand/40"
                                            >
                                                <SmartImage
                                                    src={article.image_url}
                                                    alt=""
                                                    className="size-12 shrink-0 rounded-xl"
                                                />
                                                <span className="min-w-0 flex-1">
                                                    <span className="block truncate text-xs font-semibold text-slate-900 group-hover:text-brand">
                                                        {article.title}
                                                    </span>
                                                    <span className="mt-0.5 block text-[11px] text-slate-500">
                                                        {
                                                            article.published_date_label
                                                        }
                                                    </span>
                                                </span>
                                                <ArrowRight
                                                    className="size-4 shrink-0 text-slate-400"
                                                    aria-hidden="true"
                                                />
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>

                        <div className="rounded-3xl border border-slate-200/70 bg-white p-6">
                            <div className="mb-4 flex items-center justify-between gap-3">
                                <h3 className="font-display text-sm font-bold text-slate-900">
                                    Anggota Terbaru
                                </h3>
                                <Users
                                    className="size-4 text-slate-400"
                                    aria-hidden="true"
                                />
                            </div>
                            {latestMembers.length === 0 ? (
                                <EmptySection message="Belum ada anggota yang tersimpan." />
                            ) : (
                                <ul className="space-y-3">
                                    {latestMembers.map((member) => (
                                        <li
                                            key={member.id}
                                            className="flex items-center gap-3 rounded-2xl p-2"
                                        >
                                            <SmartImage
                                                src={member.photo_url}
                                                alt={`Foto ${member.name}`}
                                                className="size-10 shrink-0 rounded-full"
                                            />
                                            <span className="min-w-0 flex-1">
                                                <span className="block truncate text-xs font-semibold text-slate-900">
                                                    {member.name}
                                                </span>
                                                <span className="mt-0.5 block truncate text-[11px] text-slate-500">
                                                    {member.gender_label} •{' '}
                                                    {member.division_name}
                                                </span>
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </div>

                    <div className="rounded-3xl border border-slate-200/70 bg-white p-6">
                        <div className="mb-4 flex items-center justify-between gap-3">
                            <h3 className="font-display text-sm font-bold text-slate-900">
                                Galeri Terbaru
                            </h3>
                            <ImageIcon
                                className="size-4 text-slate-400"
                                aria-hidden="true"
                            />
                        </div>
                        {latestGallery.length === 0 ? (
                            <EmptySection message="Belum ada foto galeri yang tersimpan." />
                        ) : (
                            <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                                {latestGallery.map((item) => (
                                    <li key={item.id}>
                                        <div className="overflow-hidden rounded-2xl border border-slate-100">
                                            <SmartImage
                                                src={item.image_url}
                                                alt={item.title}
                                                className="aspect-[4/3] w-full"
                                            />
                                        </div>
                                        <p className="mt-2 truncate text-[11px] font-semibold text-slate-700">
                                            {item.title}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                </section>
            </div>
        </>
    );
}
