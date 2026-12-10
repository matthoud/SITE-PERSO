import type { Auth } from '@/types/auth';
import type { Seo, Site } from '@/types/portal';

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
            site: Site;
            seo: Seo;
            [key: string]: unknown;
        };
    }
}
