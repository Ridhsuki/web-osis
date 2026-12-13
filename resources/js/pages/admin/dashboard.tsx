import { Head, usePage } from '@inertiajs/react';
import BrandMark from '@/components/brand-mark';
import { dashboard } from '@/routes/admin';

export default function AdminDashboard() {
    const { auth, name } = usePage().props;

    return (
        <>
            <Head title="Dashboard Admin" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <section className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                    <div className="flex items-center gap-3">
                        <div className="flex size-11 shrink-0 items-center justify-center rounded-full bg-slate-50 p-1">
                            <BrandMark decorative className="size-full" />
                        </div>
                        <div>
                            <p className="text-xs font-semibold tracking-wider text-[#0066FF] uppercase">
                                Area Admin Terautentikasi
                            </p>
                            <h1 className="text-xl font-bold tracking-tight text-slate-900">
                                Dashboard Admin {name}
                            </h1>
                        </div>
                    </div>

                    <p className="mt-4 text-sm leading-relaxed text-slate-600">
                        Selamat datang,{' '}
                        <span className="font-semibold text-slate-900">
                            {auth.user.name}
                        </span>
                        . Halaman ini adalah placeholder sementara untuk
                        memastikan rute <code className="text-xs">/admin</code>{' '}
                        terlindungi oleh sesi autentikasi server.
                    </p>
                </section>
            </div>
        </>
    );
}

AdminDashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard Admin',
            href: dashboard(),
        },
    ],
};
