import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { local } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.tsx'],
            // `vite build --ssr` writes bootstrap/ssr/ssr.js, which `php artisan inertia:start-ssr` serves.
            ssr: 'resources/js/ssr.tsx',
            refresh: true,
            // Kept in the repo, so a build never needs the network. Latin covers æ, ø and å.
            // The weight comes from each file name's ending, such as `instrument-sans-500.woff2`.
            fonts: [
                local('Instrument Sans', {
                    src: 'resources/fonts/instrument-sans',
                }),
            ],
        }),
        inertia(),
        react({
            babel: {
                plugins: ['babel-plugin-react-compiler'],
            },
        }),
        tailwindcss(),
        wayfinder({
            formVariants: true,
        }),
    ],
});
