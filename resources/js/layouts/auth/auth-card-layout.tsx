import { ShieldCheck } from 'lucide-react';
import type { PropsWithChildren } from 'react';
import BrandMark from '@/components/brand-mark';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
} from '@/components/ui/card';

export default function AuthCardLayout({
    children,
    badge,
    title,
    description,
}: PropsWithChildren<{
    badge?: string;
    name?: string;
    title?: string;
    description?: string;
}>) {
    return (
        <div className="flex min-h-svh flex-col justify-center bg-[#F4F6F9] px-4 py-12 sm:px-6 lg:px-8">
            <div className="sm:mx-auto sm:w-full sm:max-w-md">
                <div className="mb-6 flex justify-center">
                    <div className="flex min-w-0 items-center gap-2.5 select-none sm:gap-3">
                        <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white shadow-xs sm:h-11 sm:w-11">
                            <BrandMark className="size-full" />
                        </div>
                        <div className="min-w-0 leading-tight">
                            <span className="block truncate font-display text-sm font-extrabold tracking-tight text-slate-900 sm:text-base">
                                OSIS SMP BQ
                                <span className="text-[#0066FF]">.</span>
                            </span>
                            <span className="block truncate text-[9px] font-medium tracking-wider text-slate-500 uppercase sm:text-[10px]">
                                Baitul Quran Yogyakarta
                            </span>
                        </div>
                    </div>
                </div>

                <Card className="gap-0 rounded-[2rem] border-slate-100 bg-white p-8 shadow-xl shadow-slate-200/60 sm:p-10">
                    <CardHeader className="gap-0 px-0 pb-6 text-left">
                        {badge && (
                            <span className="mb-3 inline-flex w-fit items-center gap-1.5 rounded-full bg-[#EFF6FF] px-3 py-1 text-[11px] font-semibold text-[#0066FF]">
                                <ShieldCheck
                                    className="size-3.5"
                                    aria-hidden="true"
                                />
                                <span>{badge}</span>
                            </span>
                        )}
                        {title && (
                            <h1 className="font-display text-2xl font-extrabold tracking-tight text-slate-900">
                                {title}
                            </h1>
                        )}
                        {description && (
                            <CardDescription className="mt-1 text-xs leading-relaxed text-slate-500">
                                {description}
                            </CardDescription>
                        )}
                    </CardHeader>
                    <CardContent className="px-0">{children}</CardContent>
                </Card>
            </div>
        </div>
    );
}
