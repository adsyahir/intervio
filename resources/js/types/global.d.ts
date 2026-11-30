import type { Auth } from '@/types/auth';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}

declare global {
    interface Window {
        Echo: {
            join: (channel: string) => PresenceChannel;
            private: (channel: string) => PrivateChannel;
            leave: (channel: string) => void;
            leaveChannel: (channel: string) => void;
            socketId: () => string | undefined;
            connector: unknown;
        };
        csrfToken: string;
    }
}

type PresenceChannel = {
    here: (callback: (users: unknown[]) => void) => PresenceChannel;
    joining: (callback: (user: Record<string, unknown>) => void) => PresenceChannel;
    leaving: (callback: (user: Record<string, unknown>) => void) => PresenceChannel;
    listen: (event: string, callback: (e: Record<string, unknown>) => void) => PresenceChannel;
};

type PrivateChannel = {
    listen: (event: string, callback: (e: Record<string, unknown>) => void) => PrivateChannel;
    whisper: (event: string, data: Record<string, unknown>) => void;
};

export {};
