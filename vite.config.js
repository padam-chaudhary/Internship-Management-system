import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/sass/app.scss',
                'resources/js/app.js',
                'resources/css/app.css',
                'resources/css/login.css',
                'resources/css/register.css',
            ],
            refresh: true,
        }),
    ],
    server: {
        // Pin the dev server to IPv4 so the URL written to public/hot is
        // http://127.0.0.1:5173 (matches the site served at 127.0.0.1:8000)
        // instead of http://[::1]:5173.
        host: '127.0.0.1',
        port: 5173,
        strictPort: true,
        cors: true,
        hmr: { host: '127.0.0.1' },
    },
});