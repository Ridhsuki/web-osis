import type { ReactNode } from 'react';
import PublicFooter from '@/components/public-footer';
import PublicNavbar from '@/components/public-navbar';

type PublicLayoutProps = {
    children: ReactNode;
};

export default function PublicLayout({ children }: PublicLayoutProps) {
    return (
        <div className="flex min-h-svh flex-col bg-white">
            <a
                href="#main-content"
                className="sr-only rounded-full bg-brand px-4 py-2 text-sm font-semibold text-white focus:not-sr-only focus:absolute focus:top-4 focus:left-4 focus:z-50 focus:outline-none focus-visible:ring-3 focus-visible:ring-brand/40"
            >
                Lompat ke konten utama
            </a>
            <PublicNavbar />
            <main
                id="main-content"
                tabIndex={-1}
                className="flex-1 outline-none"
            >
                {children}
            </main>
            <PublicFooter />
        </div>
    );
}
