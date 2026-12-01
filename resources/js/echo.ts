import { configureEcho } from '@laravel/echo-vue';

import { filled } from '@/lib/helpers';

export const realtimeEnabled = filled(import.meta.env.VITE_REVERB_APP_KEY);

const configureRealtime = (): void => {
    if (!realtimeEnabled) {
        configureEcho({ broadcaster: 'null' });

        return;
    }

    configureEcho({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
        wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
        enabledTransports: ['ws', 'wss'],
    });
};

configureRealtime();
