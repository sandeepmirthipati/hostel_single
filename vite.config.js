import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

/*
 * SHMS front-end build.
 * Tailwind was removed because the project's design system is Bootstrap 5.3 + custom CSS;
 * Tailwind's preflight reset conflicted with Bootstrap.
 * Three.js scenes are code-split (dynamic import) and only download when needed.
 */
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    build: {
        chunkSizeWarningLimit: 700,
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (id.includes('node_modules/three')) return 'three';
                    if (id.includes('node_modules/gsap')) return 'gsap';
                },
            },
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
