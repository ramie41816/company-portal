import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/scss/app.scss',
                'resources/js/app.js',
                'resources/js/editor.js',   // Quill, quotation and schedule forms only
                'resources/js/calendar.js', // FullCalendar, schedule dashboard only
            ],
            refresh: true,
        }),
    ],
    css: {
        preprocessorOptions: {
            scss: {
                silenceDeprecations: [
                    'import',
                    'global-builtin',
                    'color-functions',
                    'if-function',
                ],
            },
        },
    },
    build: {
        // Increases the bundle warning size limit from 500kB to 1MB
        chunkSizeWarningLimit: 1000,
        // Libraries every page loads share one cached vendor chunk; Quill and FullCalendar
        // stay in their own entry chunks so other pages never download them
        rollupOptions: {
            output: {
                manualChunks(id) {
                    if (/node_modules[\\/](bootstrap|@popperjs|sweetalert2)[\\/]/.test(id)) {
                        return 'vendor';
                    }
                }
            }
        }
    }
});