import { createInertiaApp } from '@inertiajs/react';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import AdminLayout from '@/layouts/admin-layout';
import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import ErrorLayout from '@/layouts/error-layout';
import PublicLayout from '@/layouts/public-layout';
import SettingsLayout from '@/layouts/settings/layout';

const appName =
    import.meta.env.VITE_APP_NAME || 'OSIS SMP Baitul Quran Yogyakarta';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    serverHead: () => [
        `<meta data-inertia="description" name="description" content="Website resmi ${appName}." />`,
        `<meta data-inertia="application-name" name="application-name" content="${appName}" />`,
    ],
    layout: (name) => {
        switch (true) {
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [AppLayout, SettingsLayout];
            case name.startsWith('errors/'):
                return ErrorLayout;
            case name.startsWith('admin/'):
                return AdminLayout;
            default:
                return PublicLayout;
        }
    },
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        color: '#4B5563',
    },
});
