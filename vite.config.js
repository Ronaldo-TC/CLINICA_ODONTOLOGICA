import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    resolve: { alias: { events: 'events/' } },
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'public/js/odontograma-3d.js', 'public/js/odontograma/index.js', 'resources/js/radiologia-visor.js', 'resources/js/odontograma-admision.js', 'resources/js/odontograma-ficha-3d.js'],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
    worker: { format: 'es' },
    optimizeDeps: { exclude: ['@cornerstonejs/dicom-image-loader'], include: ['dicom-parser'] },
});
