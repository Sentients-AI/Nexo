import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { defineConfig } from 'vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            refresh: true,
            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
                // Arabic glyphs only; Latin text in Arabic pages falls back to
                // Instrument Sans (see --nx-font-arabic). Body and heading
                // weights are preloaded, and AppServiceProvider drops those
                // preloads on non-Arabic pages.
                bunny('IBM Plex Sans Arabic', {
                    weights: [400, 500, 600],
                    subsets: ['arabic'],
                    preload: [{ weight: 400 }, { weight: 600 }],
                }),
            ],
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        tailwindcss(),
    ],
    server: {
        // Keep Vite's asset and HMR origins valid in CSP when localhost resolves to [::1].
        host: '127.0.0.1',
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
