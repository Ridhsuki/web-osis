import { Link } from '@inertiajs/react';
import { ArrowLeft, Clock } from 'lucide-react';
import SeoHead from '@/components/seo-head';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes/admin';

type ModulePlaceholder = {
    key: string;
    title: string;
    description: string;
    issueNumber: number;
};

type AdminModulePlaceholderProps = {
    module: ModulePlaceholder;
};

export default function AdminModulePlaceholder({
    module,
}: AdminModulePlaceholderProps) {
    return (
        <>
            <SeoHead title={module.title} />

            <section
                aria-labelledby="admin-module-placeholder-heading"
                className="rounded-3xl border border-slate-200/70 bg-white p-6 sm:p-8"
            >
                <div className="mb-5 flex flex-wrap items-center gap-3">
                    <span className="flex size-11 items-center justify-center rounded-2xl bg-brand-soft text-brand">
                        <Clock className="size-5" aria-hidden="true" />
                    </span>
                    <Badge
                        variant="outline"
                        className="border-blue-200 bg-brand-soft text-[11px] font-semibold text-brand"
                    >
                        Modul Belum Tersedia
                    </Badge>
                </div>

                <h1
                    id="admin-module-placeholder-heading"
                    className="font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl"
                >
                    {module.title}
                </h1>

                <p className="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600">
                    {module.description}
                </p>

                <div className="mt-6 rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-4 text-xs leading-relaxed text-slate-600">
                    Halaman ini merupakan tujuan rute sementara agar tautan
                    navigasi dan aksi cepat dashboard mengarah ke rute admin
                    terautentikasi yang valid. Formulir tambah, ubah, hapus, dan
                    unggah berkas belum tersedia di halaman ini.
                </div>

                <div className="mt-6">
                    <Button
                        asChild
                        variant="outline"
                        className="rounded-full border-slate-200 text-xs font-semibold text-slate-700"
                    >
                        <Link href={dashboard()}>
                            <ArrowLeft className="size-4" aria-hidden="true" />
                            Kembali ke Ringkasan Dashboard
                        </Link>
                    </Button>
                </div>
            </section>
        </>
    );
}
