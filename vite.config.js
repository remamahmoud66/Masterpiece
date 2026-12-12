import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';

// The React app lives in resources/react; Laravel serves it (see SpaController + resources/views/spa.blade.php).
// npm run dev  → instant updates while working
// npm run build → public/build, what the live server uses (no Node needed there)
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/react/main.jsx'],
            refresh: ['resources/views/spa.blade.php'],
        }),
        react(),
    ],
    server: {
        watch: { ignored: ['**/storage/framework/views/**'] },
    },
});
