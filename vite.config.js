import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { google } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // One stylesheet, but a bundle per area so guests never download
            // the admin charts or the gate's QR scanner.
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/admin.js',
                'resources/js/gate.js',
            ],
            refresh: true,
            // Downloaded at build time and served from our own domain.
            fonts: [
                google('Cormorant Garamond', {
                    alias: 'cormorant',
                    weights: [500, 600],
                    styles: ['normal', 'italic'],
                    preload: [{ weight: 500 }],
                }),
                google('Inter', {
                    weights: [400, 500, 600],
                    preload: [{ weight: 400 }],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
