import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

/*
 * SHMS front-end build — Luxury Hospitality Edition (2D Editorial & GSAP Motion).
 * All Three.js / 3D dependencies have been completely removed.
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
