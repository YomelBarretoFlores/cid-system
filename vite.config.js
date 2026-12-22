import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/css/filament/admin/theme.css', 'resources/css/filament/docente/theme.css'],
            refresh: true,
            fonts: [
                bunny('Figtree', {
                    weights: [400, 500, 600, 700],
                }),
                bunny('Schibsted Grotesk', {
                    weights: [500, 600, 700],
                }),
                // The public pages use the typefaces of the UNASAM identity manual.
                bunny('Montserrat', {
                    weights: [500, 600, 700],
                    preload: false,
                }),
                bunny('Roboto', {
                    weights: [400, 500, 600, 700],
                    preload: false,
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
