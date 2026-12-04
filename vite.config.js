import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import licenciasDeTerceros from './build-tools/licencias-de-terceros.js';

export default defineConfig({
    plugins: [
        laravel({
            input: 'resources/js/app.jsx',
            refresh: true,
        }),
        react(),
        // Avisos de licencia de las bibliotecas incluidas → public/build/licencias-de-terceros.txt
        licenciasDeTerceros(),
    ],
});
