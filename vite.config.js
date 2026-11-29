import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { local } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            // Self-hosted WOFF2 only (Latin subset; SIL Open Font License, originally from Bunny Fonts).
            // The remote providers emit separate WOFF and WOFF2 @font-face rules for the same character range,
            // so browsers downloaded every font twice (QA defect, Part 6.2).
            // optimizedFallbacks is off explicitly: the feature needs the optional "fontaine" package, which is not
            // installed, so the plugin was already skipping it (with a warning). The fallbacks in app.css are unchanged.
            fonts: [
                local('Inter', {
                    optimizedFallbacks: false,
                    variants: [400, 500, 600].map((weight) => ({ src: `resources/fonts/inter/inter-${weight}-normal.woff2`, weight })),
                }),
                local('Manrope', {
                    optimizedFallbacks: false,
                    variants: [600, 700].map((weight) => ({ src: `resources/fonts/manrope/manrope-${weight}-normal.woff2`, weight })),
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            // Generated browser-test output (results, screenshots, logs, live browser profiles with locked files),
            // including the preserved baseline-6-3/ and final-6-3/ folders: never source, and locked files cause EBUSY errors.
            ignored: ['**/storage/framework/views/**', '**/tests/Browser/output/**'],
        },
    },
});
