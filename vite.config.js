import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Only JavaScript is bundled. Bootstrap and the project stylesheet stay plain files in
// public/, so there is no CSS build step and no second CSS framework.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
