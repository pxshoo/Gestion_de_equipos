import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    server: {
        host: '127.0.0.1',
        allowedHosts: ['localhost', '127.0.0.1'],
        cors: { origin: /^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?$/ },
        fs: {
            deny: ['.env', '.env.*', '**/.git/**', '**/storage/**', '**/database/**', '**/output/**', '**/auth.json', '**/*.pem', '**/*.key'],
        },
    },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
});
