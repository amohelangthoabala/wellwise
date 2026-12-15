import type { Flash, SiteShared } from '@/site/types';
import type { Auth } from '@/types/auth';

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
            inboxUnread: number | null;
            vapidPublicKey: string | null;
            site: SiteShared | null;
            flash: Flash;
            [key: string]: unknown;
        };
    }
}
