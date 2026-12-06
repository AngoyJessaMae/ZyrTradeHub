import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const backendDirectory = path.dirname(fileURLToPath(import.meta.url));
export default defineConfig({
    plugins: [
        laravel({
            input: ['../static/css/app.css', '../static/js/app.js'],
            refresh: ['../templates/**/*.blade.php'],
        }),
    ],
    resolve: {
        alias: {
            bootstrap: path.join(backendDirectory, 'node_modules/bootstrap'),
            'chart.js': path.join(backendDirectory, 'node_modules/chart.js'),
            lucide: path.join(backendDirectory, 'node_modules/lucide'),
        },
    },
});
