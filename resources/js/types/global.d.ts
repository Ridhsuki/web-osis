import type { Auth } from '@/types/auth';
import type { PublicSearchIndex } from '@/types/search';
import type { SeoMetadata } from '@/types/seo';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            publicSearch?: PublicSearchIndex;
            seo?: SeoMetadata;
            [key: string]: unknown;
        };
    }
}
