import { Link } from '@inertiajs/react';
import {
    Compass,
    RefreshCw,
    ServerCrash,
    ShieldAlert,
    TimerOff,
    type LucideIcon,
} from 'lucide-react';
import SeoHead from '@/components/seo-head';

type ErrorStatus = 403 | 404 | 419 | 500;

type ErrorPageProps = {
    status?: number;
};

type ErrorContent = {
    title: string;
    description: string;
    hint: string;
    icon: LucideIcon;
};

const errorContent: Record<ErrorStatus, ErrorContent> = {
    403: {
        title: 'Anda tidak memiliki akses ke halaman ini',
        description:
            'Halaman ini hanya tersedia untuk pengguna dengan hak akses tertentu. Kembali ke beranda untuk melanjutkan penjelajahan.',
        hint: 'Jika Anda yakin seharusnya memiliki akses, hubungi pengurus OSIS.',
        icon: ShieldAlert,
    },
    404: {
        title: 'Halaman tidak ditemukan',
        description:
            'Halaman yang Anda cari mungkin telah dipindahkan, dihapus, atau alamatnya salah. Periksa kembali tautan yang Anda gunakan.',
        hint: 'Gunakan navigasi di atas untuk kembali menjelajahi situs OSIS.',
        icon: Compass,
    },
    419: {
        title: 'Sesi Anda telah kedaluwarsa',
        description:
            'Halaman ini kedaluwarsa karena sesi keamanan berakhir atau Anda membuka halaman terlalu lama. Muat ulang halaman untuk melanjutkan.',
        hint: 'Jika Anda baru mengisi formulir, isian yang belum terkirim mungkin perlu diisi ulang.',
        icon: TimerOff,
    },
    500: {
        title: 'Terjadi kesalahan pada server',
        description:
            'Kami tidak dapat memproses permintaan Anda saat ini. Silakan muat ulang halaman atau kembali ke beranda untuk mencoba lagi.',
        hint: 'Jika masalah berlanjut, hubungi pengurus OSIS agar dapat kami tindak lanjuti.',
        icon: ServerCrash,
    },
};

function resolveStatus(status: number | undefined): ErrorStatus {
    return status === 403 || status === 404 || status === 419 || status === 500
        ? status
        : 500;
}

export default function ErrorPage({ status }: ErrorPageProps) {
    const resolvedStatus = resolveStatus(status);
    const content = errorContent[resolvedStatus];
    const Icon = content.icon;
    const canReload = resolvedStatus === 419 || resolvedStatus === 500;

    return (
        <>
            <SeoHead title={`${resolvedStatus} - ${content.title}`} />

            <div className="flex min-h-[65svh] items-center justify-center bg-surface px-4 py-12 sm:py-20">
                <section
                    aria-labelledby="error-page-heading"
                    className="w-full max-w-xl rounded-3xl border border-slate-200/80 bg-white p-6 text-center shadow-sm sm:p-10"
                >
                    <div className="mb-5 flex items-center justify-center gap-3">
                        <span className="flex size-12 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                            <Icon aria-hidden="true" className="size-6" />
                        </span>
                        <span className="rounded-full border border-slate-200 bg-white px-3.5 py-1 font-display text-sm font-bold text-slate-700">
                            {resolvedStatus}
                        </span>
                    </div>

                    <p className="mb-2 text-[11px] font-semibold tracking-widest text-brand uppercase">
                        Kode kesalahan {resolvedStatus}
                    </p>
                    <h1
                        id="error-page-heading"
                        className="mb-3 font-display text-2xl leading-tight font-extrabold tracking-tight text-ink sm:text-3xl"
                    >
                        {content.title}
                    </h1>
                    <p className="mx-auto mb-7 max-w-md text-xs leading-relaxed text-ink-muted sm:text-sm">
                        {content.description}
                    </p>

                    <div className="flex flex-col items-stretch justify-center gap-2.5 sm:flex-row sm:items-center">
                        {canReload && (
                            <button
                                type="button"
                                onClick={() => window.location.reload()}
                                className="inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-brand px-6 py-3 text-xs font-semibold text-white shadow-sm shadow-blue-600/20 transition outline-none hover:bg-brand-hover focus-visible:ring-3 focus-visible:ring-brand/40 motion-reduce:transition-none sm:text-sm"
                            >
                                <RefreshCw
                                    aria-hidden="true"
                                    className="size-4"
                                />
                                <span>Muat Ulang Halaman</span>
                            </button>
                        )}
                        <Link
                            href="/"
                            className={
                                canReload
                                    ? 'inline-flex min-h-11 items-center justify-center gap-2 rounded-full border border-slate-200 bg-white px-6 py-3 text-xs font-semibold text-slate-800 transition outline-none hover:border-brand hover:text-brand focus-visible:ring-3 focus-visible:ring-brand/40 motion-reduce:transition-none sm:text-sm'
                                    : 'inline-flex min-h-11 items-center justify-center gap-2 rounded-full bg-brand px-6 py-3 text-xs font-semibold text-white shadow-sm shadow-blue-600/20 transition outline-none hover:bg-brand-hover focus-visible:ring-3 focus-visible:ring-brand/40 motion-reduce:transition-none sm:text-sm'
                            }
                        >
                            Kembali ke Beranda
                        </Link>
                    </div>

                    <p className="mt-6 text-[11px] leading-relaxed text-slate-600">
                        {content.hint}
                    </p>
                </section>
            </div>
        </>
    );
}
