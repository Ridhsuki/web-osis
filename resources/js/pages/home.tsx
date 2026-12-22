import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    ArrowUpRight,
    Calendar,
    Newspaper,
    Users,
} from 'lucide-react';
import FadeUp from '@/components/fade-up';
import SectionHeading from '@/components/section-heading';
import SeoHead from '@/components/seo-head';
import SmartImage from '@/components/smart-image';
import { cn } from '@/lib/utils';
import { show as newsShow } from '@/routes/news';

type HomepageMedia = {
    title: string | null;
    image_url: string;
    is_placeholder: boolean;
};

type HomepageStatistics = {
    members: number;
    divisions: number;
};

type PillarPayload = {
    id: number;
    title: string;
    description: string;
    avatar_url: string;
};

type DivisionSummary = {
    id: number;
    name: string;
    sort_order: number;
    members_count: number;
};

type FeaturedMember = {
    id: number;
    name: string;
    gender: string;
    gender_label: string;
    photo_url: string;
    division_name: string | null;
};

type NewsSummary = {
    id: number;
    title: string;
    slug: string;
    excerpt: string;
    published_date: string;
    published_date_label: string;
    image_url: string;
};

type GallerySummary = {
    id: number;
    title: string;
    description: string;
    image_url: string;
};

type HomeProps = {
    media: {
        hero: HomepageMedia;
        banner: HomepageMedia;
    };
    statistics: HomepageStatistics;
    pillars: PillarPayload[];
    divisions: DivisionSummary[];
    featuredMembers: FeaturedMember[];
    latestNews: NewsSummary[];
    latestGallery: GallerySummary[];
};

const cardBackdrops = [
    'bg-[#E6EEF8]',
    'bg-[#E4EFEA]',
    'bg-[#EAE8F4]',
    'bg-[#F1ECE4]',
];

function EmptyState({ message }: { message: string }) {
    return (
        <div className="rounded-2xl border border-dashed border-slate-200 bg-white px-5 py-8 text-center text-xs text-ink-muted sm:text-sm">
            {message}
        </div>
    );
}

export default function Home({
    media,
    statistics,
    pillars,
    divisions,
    featuredMembers,
    latestNews,
    latestGallery,
}: HomeProps) {
    return (
        <>
            <SeoHead title="Beranda" />

            {/* 1. Hero */}
            <section
                aria-labelledby="home-hero-heading"
                className="overflow-hidden bg-surface"
            >
                <div className="mx-auto max-w-7xl px-4 pt-7 pb-0 sm:px-6 sm:pt-10 lg:px-8 lg:pt-14">
                    <div className="grid grid-cols-1 items-center gap-6 sm:gap-8 lg:grid-cols-12 lg:gap-10">
                        <FadeUp
                            immediate
                            className="pb-4 sm:pb-8 lg:col-span-6 lg:pb-16"
                        >
                            <div className="mb-4 inline-flex max-w-full items-center gap-2 rounded-full border border-slate-200/70 bg-white px-3 py-1.5 text-[11px] font-semibold text-brand-hover shadow-2xs sm:mb-6 sm:px-3.5 sm:text-xs">
                                <span className="size-2 shrink-0 rounded-full bg-brand" />
                                <span className="truncate">
                                    Profil Resmi OSIS SMP Baitul Quran
                                    Yogyakarta
                                </span>
                            </div>

                            <h1
                                id="home-hero-heading"
                                className="mb-4 font-display text-[32px] leading-[1.15] font-extrabold tracking-tight text-ink sm:mb-5 sm:text-5xl sm:leading-[1.12] lg:text-[52px]"
                            >
                                <span className="block">
                                    Generasi Qur&apos;ani,
                                </span>
                                <span className="block">
                                    Cerdas &amp; Berakhlak
                                </span>
                                <span className="block text-brand">
                                    Mulia Berkarya.
                                </span>
                            </h1>

                            <p className="mb-6 max-w-lg text-xs leading-relaxed text-slate-600 sm:mb-8 sm:text-base">
                                Organisasi Siswa Intra Sekolah (OSIS) SMP Baitul
                                Quran Yogyakarta hadir sebagai wadah pembinaan
                                kepemimpinan, pengembangan potensi akademik,
                                kreativitas, dan pengabdian pelajar yang
                                berlandaskan nilai-nilai Al-Qur&apos;an.
                            </p>

                            <div className="flex flex-col items-stretch gap-2.5 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3.5">
                                <Link
                                    href="/divisi"
                                    className="inline-flex min-h-11 items-center justify-center gap-2.5 rounded-full bg-brand px-6 py-3 text-xs font-semibold text-white shadow-sm shadow-blue-600/20 transition-all outline-none hover:-translate-y-0.5 hover:bg-brand-hover focus-visible:ring-3 focus-visible:ring-brand/40 sm:px-7 sm:py-3.5 sm:text-sm"
                                >
                                    <span>Jelajahi Struktur Divisi</span>
                                    <ArrowRight
                                        aria-hidden="true"
                                        className="size-4"
                                    />
                                </Link>
                                <Link
                                    href="/anggota"
                                    className="inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-slate-200 bg-white px-6 py-3 text-xs font-semibold text-slate-800 transition-all outline-none hover:border-slate-300 hover:bg-slate-50 focus-visible:ring-3 focus-visible:ring-brand/40 sm:py-3.5 sm:text-sm"
                                >
                                    <span>
                                        Direktori Anggota ({statistics.members})
                                    </span>
                                </Link>
                            </div>
                        </FadeUp>

                        <div className="flex justify-center self-end lg:col-span-6 lg:justify-end">
                            <FadeUp
                                immediate
                                className="relative w-full max-w-md lg:max-w-lg"
                            >
                                <div className="relative aspect-[4/3.8] overflow-hidden rounded-t-[1.75rem] bg-[#E8EEF5] shadow-sm sm:aspect-[4/4.2] sm:rounded-t-[2.25rem]">
                                    <SmartImage
                                        src={media.hero.image_url}
                                        alt={
                                            media.hero.title ??
                                            'Pengurus OSIS SMP Baitul Quran Yogyakarta'
                                        }
                                        loading="eager"
                                        fetchPriority="high"
                                        className="h-full w-full object-cover object-top"
                                    />
                                </div>

                                <div className="absolute right-3 bottom-3 left-3 rounded-2xl border border-slate-100 bg-white/95 px-3.5 py-2.5 shadow-lg backdrop-blur-md sm:right-auto sm:bottom-5 sm:left-5 sm:px-5 sm:py-3.5">
                                    <div className="flex items-center gap-3 sm:gap-4">
                                        <div className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand sm:size-10">
                                            <Users
                                                aria-hidden="true"
                                                className="size-4 sm:size-5"
                                            />
                                        </div>
                                        <div className="min-w-0">
                                            <p className="truncate text-[11px] font-medium text-slate-600 sm:text-xs">
                                                OSIS SMP Baitul Quran Yogyakarta
                                            </p>
                                            <p className="font-display text-xs font-bold text-ink sm:text-base">
                                                {statistics.members} Pengurus
                                                &bull; {statistics.divisions}{' '}
                                                Bidang Kerja
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </FadeUp>
                        </div>
                    </div>
                </div>
            </section>

            {/* 2. Introduction banner */}
            <section
                aria-labelledby="tentang-organisasi-heading"
                className="bg-white py-10 sm:py-16"
            >
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <FadeUp>
                        <div className="mb-6 flex flex-col justify-between gap-3 border-b border-slate-100 pb-5 sm:mb-8 sm:flex-row sm:items-center sm:gap-4 sm:pb-7">
                            <div className="flex items-center justify-between">
                                <span className="font-display text-base font-bold tracking-tight text-ink sm:text-lg">
                                    Tentang Organisasi
                                </span>
                                <Link
                                    href="/galeri"
                                    className="inline-flex min-h-11 items-center rounded-full border border-slate-200 px-3.5 py-2 text-[11px] font-semibold text-slate-700 outline-none focus-visible:ring-3 focus-visible:ring-brand/40 sm:hidden"
                                >
                                    Galeri
                                </Link>
                            </div>
                            <div className="no-scrollbar flex items-center gap-4 overflow-x-auto text-xs font-medium whitespace-nowrap text-ink-muted sm:gap-5 sm:pb-0 sm:text-sm">
                                <a
                                    href="#pengenalan"
                                    className="inline-flex min-h-11 items-center transition outline-none hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40"
                                >
                                    Visi &amp; Pilar
                                </a>
                                <a
                                    href="#ringkasan-divisi"
                                    className="inline-flex min-h-11 items-center transition outline-none hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40"
                                >
                                    Struktur Divisi
                                </a>
                                <a
                                    href="#anggota-pilihan"
                                    className="inline-flex min-h-11 items-center transition outline-none hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40"
                                >
                                    Pengurus Pilihan
                                </a>
                                <a
                                    href="#berita-terbaru"
                                    className="inline-flex min-h-11 items-center transition outline-none hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40"
                                >
                                    Publikasi
                                </a>
                            </div>
                            <Link
                                href="/galeri"
                                className="hidden min-h-11 items-center rounded-full border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40 sm:inline-flex"
                            >
                                Dokumentasi Kegiatan
                            </Link>
                        </div>
                    </FadeUp>

                    <FadeUp>
                        <div
                            id="pengenalan"
                            className="relative overflow-hidden rounded-[1.5rem] bg-ink shadow-sm sm:rounded-[2rem]"
                        >
                            <div className="grid grid-cols-1 items-center lg:grid-cols-12">
                                <div className="z-10 p-6 sm:p-12 lg:col-span-6 lg:p-14">
                                    <p className="mb-2.5 text-[11px] font-semibold tracking-widest text-blue-300 uppercase sm:mb-3 sm:text-xs">
                                        Pengenalan OSIS SMP Baitul Quran
                                        Yogyakarta
                                    </p>
                                    <h2
                                        id="tentang-organisasi-heading"
                                        className="mb-3.5 font-display text-2xl leading-tight font-bold tracking-tight text-white sm:mb-4 sm:text-4xl"
                                    >
                                        Mari bertumbuh dan berprestasi bersama!
                                    </h2>
                                    <p className="mb-6 max-w-md text-xs leading-relaxed text-slate-300 sm:mb-7 sm:text-base">
                                        Menyatukan semangat ukhuwah siswa ikhwan
                                        dan akhwat SMP Baitul Quran Yogyakarta
                                        untuk melahirkan program kerja yang
                                        kreatif, tertib, dan menginspirasi.
                                    </p>
                                    <Link
                                        href="/anggota"
                                        className="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-full bg-white px-6 py-3 text-xs font-semibold text-ink shadow-sm transition-all outline-none hover:bg-brand-soft hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40 sm:w-auto sm:text-sm"
                                    >
                                        <span>Kenali Pengurus OSIS</span>
                                        <ArrowRight
                                            aria-hidden="true"
                                            className="size-4"
                                        />
                                    </Link>
                                </div>

                                <div className="relative h-52 sm:h-80 lg:col-span-6 lg:h-[380px]">
                                    <SmartImage
                                        src={media.banner.image_url}
                                        alt={
                                            media.banner.title ??
                                            'Kolaborasi Pengurus OSIS SMP Baitul Quran Yogyakarta'
                                        }
                                        className="h-full w-full object-cover"
                                    />
                                    <div className="absolute inset-y-0 left-0 hidden w-24 bg-gradient-to-r from-ink to-transparent lg:block" />
                                </div>
                            </div>
                        </div>
                    </FadeUp>

                    {/* 3. Organization pillars */}
                    <div className="mt-8 grid grid-cols-1 gap-4 pt-2 sm:mt-12 sm:gap-8 sm:pt-4 md:grid-cols-3">
                        {pillars.length === 0 ? (
                            <div className="md:col-span-3">
                                <EmptyState message="Pilar organisasi belum ditambahkan." />
                            </div>
                        ) : (
                            pillars.map((pillar, index) => (
                                <FadeUp
                                    key={pillar.id}
                                    delay={index * 90}
                                    className="h-full"
                                >
                                    <div className="h-full rounded-2xl border border-slate-100 bg-[#F8FAFC] p-4 transition sm:p-2 md:border-0 md:bg-transparent">
                                        <div className="mb-2.5 flex items-center gap-3.5 sm:mb-3">
                                            <SmartImage
                                                src={pillar.avatar_url}
                                                alt={pillar.title}
                                                className="h-10 w-10 shrink-0 rounded-full object-cover object-top ring-2 ring-brand-soft sm:h-11 sm:w-11"
                                            />
                                            <h3 className="font-display text-sm font-bold text-ink sm:text-base">
                                                {pillar.title}
                                            </h3>
                                        </div>
                                        <p className="text-xs leading-relaxed text-ink-muted sm:text-sm">
                                            {pillar.description}
                                        </p>
                                    </div>
                                </FadeUp>
                            ))
                        )}
                    </div>
                </div>
            </section>

            {/* 4. Division summary */}
            <section
                id="ringkasan-divisi"
                aria-labelledby="ringkasan-divisi-heading"
                className="border-t border-slate-100 bg-white py-12 sm:py-16"
            >
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="mb-7 flex flex-wrap items-end justify-between gap-3 sm:mb-9 sm:gap-4">
                        <SectionHeading
                            id="ringkasan-divisi-heading"
                            eyebrow="Struktur Kepengurusan"
                            title="Ringkasan Divisi Organisasi"
                        />
                        <Link
                            href="/divisi"
                            className="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-brand transition outline-none hover:text-brand-hover focus-visible:ring-3 focus-visible:ring-brand/40 sm:text-sm"
                        >
                            <span>Lihat Semua Divisi</span>
                            <ArrowRight aria-hidden="true" className="size-4" />
                        </Link>
                    </div>

                    {divisions.length === 0 ? (
                        <EmptyState message="Data divisi belum tersedia." />
                    ) : (
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-4">
                            {divisions.map((division, index) => (
                                <FadeUp
                                    key={division.id}
                                    delay={index * 75}
                                    className="h-full"
                                >
                                    <Link
                                        href="/divisi"
                                        className="group flex h-full flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-5 transition-all duration-300 outline-none hover:border-brand/40 hover:shadow-lg hover:shadow-slate-200/50 focus-visible:ring-3 focus-visible:ring-brand/40 sm:rounded-3xl sm:p-6"
                                    >
                                        <div>
                                            <div className="mb-4 flex items-center justify-between">
                                                <span className="inline-flex size-9 items-center justify-center rounded-2xl bg-brand-soft font-display text-xs font-bold text-brand">
                                                    {String(
                                                        division.sort_order,
                                                    ).padStart(2, '0')}
                                                </span>
                                                <span className="rounded-full bg-slate-100 px-3 py-1 text-[11px] font-medium text-slate-600">
                                                    {division.members_count}{' '}
                                                    Anggota
                                                </span>
                                            </div>
                                            <h3 className="font-display text-base leading-snug font-bold text-ink transition group-hover:text-brand">
                                                {division.name}
                                            </h3>
                                        </div>

                                        <div className="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 text-xs font-medium text-slate-600 transition group-hover:text-brand">
                                            <span>Lihat Daftar Anggota</span>
                                            <ArrowUpRight
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                        </div>
                                    </Link>
                                </FadeUp>
                            ))}
                        </div>
                    )}
                </div>
            </section>

            {/* 5. Featured members */}
            <section
                id="anggota-pilihan"
                aria-labelledby="anggota-pilihan-heading"
                className="bg-surface py-12 sm:py-20"
            >
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="mb-7 flex flex-wrap items-center justify-between gap-3 sm:mb-10 sm:gap-4">
                        <SectionHeading
                            id="anggota-pilihan-heading"
                            title="Profil Anggota Pilihan"
                            description="Mengenal lebih dekat para penggerak utama di setiap divisi organisasi."
                        />
                        <Link
                            href="/anggota"
                            className="inline-flex min-h-11 items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-800 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40 sm:px-5 sm:py-2.5"
                        >
                            <span>Semua Anggota</span>
                            <ArrowRight
                                aria-hidden="true"
                                className="size-3.5"
                            />
                        </Link>
                    </div>

                    {featuredMembers.length === 0 ? (
                        <EmptyState message="Profil pengurus belum tersedia." />
                    ) : (
                        <div className="grid grid-cols-2 gap-3.5 sm:gap-6 lg:grid-cols-4">
                            {featuredMembers.map((member, index) => (
                                <FadeUp key={member.id} delay={index * 85}>
                                    <Link
                                        href="/anggota"
                                        className="group block outline-none focus-visible:ring-3 focus-visible:ring-brand/40"
                                    >
                                        <div
                                            className={cn(
                                                'relative mb-2.5 aspect-[4/4.3] overflow-hidden rounded-2xl shadow-2xs sm:mb-3.5 sm:rounded-[1.5rem]',
                                                cardBackdrops[
                                                    index % cardBackdrops.length
                                                ],
                                            )}
                                        >
                                            <SmartImage
                                                src={member.photo_url}
                                                alt={member.name}
                                                className="h-full w-full object-cover object-top transition-transform duration-500 group-hover:scale-105"
                                            />
                                            <div className="absolute top-2 right-2 sm:top-3 sm:right-3">
                                                <span className="rounded-full bg-white/90 px-2 py-0.5 text-[9px] font-semibold tracking-wide text-slate-700 uppercase shadow-2xs backdrop-blur-xs sm:px-2.5 sm:py-1 sm:text-[10px]">
                                                    {member.gender_label}
                                                </span>
                                            </div>
                                        </div>
                                        <h3 className="line-clamp-1 font-display text-xs font-bold text-ink transition group-hover:text-brand sm:text-base">
                                            {member.name}
                                        </h3>
                                        <p className="mt-0.5 line-clamp-1 text-[11px] text-slate-600 sm:text-xs">
                                            {member.division_name ??
                                                'Anggota Aktif'}
                                        </p>
                                    </Link>
                                </FadeUp>
                            ))}
                        </div>
                    )}
                </div>
            </section>

            {/* 6. Latest news */}
            <section
                id="berita-terbaru"
                aria-labelledby="berita-terbaru-heading"
                className="bg-white py-12 sm:py-20"
            >
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="mb-7 flex flex-wrap items-end justify-between gap-3 sm:mb-10 sm:gap-4">
                        <SectionHeading
                            id="berita-terbaru-heading"
                            eyebrow="Kabar & Publikasi"
                            title="Berita & Kegiatan Terbaru"
                        />
                        <Link
                            href="/berita"
                            className="inline-flex min-h-11 items-center gap-1.5 text-xs font-semibold text-brand transition outline-none hover:text-brand-hover focus-visible:ring-3 focus-visible:ring-brand/40 sm:text-sm"
                        >
                            <span>Arsip Berita Lengkap</span>
                            <ArrowRight aria-hidden="true" className="size-4" />
                        </Link>
                    </div>

                    {latestNews.length === 0 ? (
                        <EmptyState message="Belum ada berita yang dipublikasikan." />
                    ) : (
                        <div className="space-y-4 sm:space-y-6">
                            {latestNews.map((article, index) => (
                                <FadeUp key={article.id} delay={index * 90}>
                                    <Link
                                        href={newsShow.url(article.slug)}
                                        className="group block rounded-2xl border border-slate-100 bg-white p-3.5 transition-all outline-none hover:border-slate-200 hover:shadow-md focus-visible:ring-3 focus-visible:ring-brand/40 sm:rounded-3xl sm:p-5"
                                    >
                                        <article className="flex flex-col items-start gap-4 sm:gap-6 md:flex-row md:items-center">
                                            <div className="aspect-[16/9] w-full shrink-0 overflow-hidden rounded-xl bg-slate-100 sm:aspect-[16/10] sm:rounded-2xl md:w-64 lg:w-72">
                                                <SmartImage
                                                    src={article.image_url}
                                                    alt={article.title}
                                                    className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                                />
                                            </div>

                                            <div className="w-full min-w-0 flex-1">
                                                <div className="mb-2 flex flex-col justify-between gap-1.5 sm:flex-row sm:items-center sm:gap-2">
                                                    <h3 className="line-clamp-2 font-display text-base font-bold text-ink transition group-hover:text-brand sm:line-clamp-1 sm:text-xl">
                                                        {article.title}
                                                    </h3>
                                                    <span className="inline-flex shrink-0 items-center gap-1.5 text-[11px] font-medium text-slate-600 sm:text-xs">
                                                        <Calendar
                                                            aria-hidden="true"
                                                            className="size-3.5"
                                                        />
                                                        {
                                                            article.published_date_label
                                                        }
                                                    </span>
                                                </div>

                                                <p className="mb-4 line-clamp-2 text-xs leading-relaxed text-ink-muted sm:mb-5 sm:text-sm">
                                                    {article.excerpt}
                                                </p>

                                                <div className="flex items-center justify-between gap-3 border-t border-slate-100 pt-2 sm:border-0 sm:pt-0">
                                                    <div className="flex min-w-0 items-center gap-2 text-[11px] text-slate-600 sm:text-xs">
                                                        <span className="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-brand-soft text-brand">
                                                            <Newspaper
                                                                aria-hidden="true"
                                                                className="size-3"
                                                            />
                                                        </span>
                                                        <span className="truncate">
                                                            Publikasi Resmi
                                                            Organisasi
                                                        </span>
                                                    </div>

                                                    <span className="shrink-0 rounded-full bg-brand px-4 py-2 text-xs font-semibold text-white shadow-2xs transition group-hover:bg-brand-hover sm:px-5">
                                                        Baca Artikel
                                                    </span>
                                                </div>
                                            </div>
                                        </article>
                                    </Link>
                                </FadeUp>
                            ))}
                        </div>
                    )}
                </div>
            </section>

            {/* 7. Latest gallery */}
            <section
                id="galeri-terbaru"
                aria-labelledby="galeri-terbaru-heading"
                className="bg-surface py-12 sm:py-20"
            >
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="mb-7 flex flex-wrap items-end justify-between gap-3 sm:mb-10 sm:gap-4">
                        <SectionHeading
                            id="galeri-terbaru-heading"
                            eyebrow="Lensa Kegiatan"
                            title="Foto Galeri Terbaru"
                        />
                        <Link
                            href="/galeri"
                            className="inline-flex min-h-11 items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-800 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40 sm:px-5 sm:py-2.5"
                        >
                            <span>Buka Galeri Penuh</span>
                            <ArrowRight
                                aria-hidden="true"
                                className="size-3.5"
                            />
                        </Link>
                    </div>

                    {latestGallery.length === 0 ? (
                        <EmptyState message="Belum ada dokumentasi galeri." />
                    ) : (
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 sm:gap-5 lg:grid-cols-4">
                            {latestGallery.map((photo, index) => (
                                <FadeUp key={photo.id} delay={index * 80}>
                                    <Link
                                        href="/galeri"
                                        className="group relative block aspect-[4/3] cursor-pointer overflow-hidden rounded-2xl bg-white shadow-2xs outline-none focus-visible:ring-3 focus-visible:ring-brand/40 sm:rounded-3xl"
                                    >
                                        <SmartImage
                                            src={photo.image_url}
                                            alt={photo.title}
                                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                        />
                                        <div className="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-950/15 to-transparent opacity-85 transition-opacity group-hover:opacity-95" />
                                        <div className="absolute inset-x-0 bottom-0 p-4 text-white">
                                            <p className="line-clamp-1 font-display text-sm font-bold">
                                                {photo.title}
                                            </p>
                                            <p className="mt-0.5 line-clamp-1 text-[11px] text-slate-200">
                                                {photo.description}
                                            </p>
                                        </div>
                                    </Link>
                                </FadeUp>
                            ))}
                        </div>
                    )}
                </div>
            </section>
        </>
    );
}
