import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.tsx',
            refresh: true,
        }),
        react(),
    ],
    // Bind IPv4 so pages served on http://127.0.0.1:* can load Vite HMR assets
    // (default [::1] causes blank Inertia pages when browsing via 127.0.0.1).
    server: {
        host: '127.0.0.1',
        port: 5173,
        strictPort: true,
        hmr: {
            host: '127.0.0.1',
        },
        // Avoid EBUSY crash when watching locked binaries under storage/bin (e.g. cloudflared.exe).
        watch: {
            ignored: ['**/storage/**', '**/public/build/**'],
        },
    },
});
