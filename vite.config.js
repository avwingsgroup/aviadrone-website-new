import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/ts/app.ts', 'resources/css/admin.css', 'resources/ts/admin.ts'],
            refresh: true,
            // Fonts are downloaded at build time and served from /build (no third-party requests).
            fonts: [
                bunny('DM Sans', {
                    weights: [300, 400, 500, 600, 700],
                    preload: [{ weight: 300 }, { weight: 400 }],
                    subsets: ['latin', 'latin-ext'],
                }),
            ],
        }),
        tailwindcss(),
    ],
    build: {
        target: 'es2020',
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
